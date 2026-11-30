<?php

/**
 * @package     AiBoost\V1\Core\Output
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Output;

use AiBoost\V1\Core\Host\HostFacts;

defined('ABSPATH') or die;

final class Marker
{
    public const QUIET_START_OPEN = '<!--mb7:s';
    public const QUIET_END        = '<!--mb7:e-->';

    public const NATIVE_RECORD_OPEN = '<!-- Also emitted via the CMS head: ';

    public const MARK_ATTR = 'data-mb7';

    public const SITEMAP_NS = 'https://aiboostnow.com/xmlns/sitemap';

    public const SITEMAP_NS_ATTR = 'xmlns:aiboost="' . self::SITEMAP_NS . '"';

    public const QUIET_FILE_END = '<!--mb7-->';

    private const TAG_PATTERN = '#<[a-zA-Z][a-zA-Z0-9:._-]*(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>#s';

    private const RAW_TEXT_ELEMENTS = ['script', 'style', 'textarea', 'title', 'noscript'];

    public static function blockStart(): string
    {
        return '<!-- ' . HostFacts::signingName() . ' - Start -->';
    }

    public static function blockEnd(): string
    {
        return '<!-- ' . HostFacts::signingName() . ' - End -->';
    }

    /**
     * @param list<string> $nativeTags
     */
    public static function quietStart(array $nativeTags): string
    {
        if ($nativeTags === []) {
            return self::QUIET_START_OPEN . '-->';
        }
        $payload = str_replace(['--', '>', '<'], '', ' ' . implode(', ', $nativeTags));

        return self::QUIET_START_OPEN . rtrim($payload, '-') . '-->';
    }

    public static function fileEnd(bool $hideComments): string
    {
        return $hideComments ? self::QUIET_FILE_END : self::namedFileEnd();
    }

    private static function namedFileEnd(): string
    {
        return self::namedFileEndOf(HostFacts::signingName());
    }

    private static function namedFileEndOf(string $name): string
    {
        return '<!-- ' . $name . ' -->';
    }

    public static function signsSitemap(string $xml): bool
    {
        return preg_match('/<(?:[A-Za-z_][\\w.-]*:)?(?:urlset|sitemapindex)\\b[^>]*>/', $xml, $m) === 1
            && str_contains($m[0], self::SITEMAP_NS);
    }

    public static function signsGuide(string $text): bool
    {
        $lines = preg_split('/\\r\\n|\\r|\\n/', rtrim($text)) ?: [];
        $last  = trim((string) end($lines));

        return $last === self::namedFileEnd() || $last === self::QUIET_FILE_END
            || \in_array($last, array_map(self::namedFileEndOf(...), HostFacts::siblingSigningNames()), true);
    }

    public static function sealComments(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $open = 0;
        $i    = 0;
        $len  = strlen($html);

        while ($i < $len) {
            if ($open === 0) {
                $next = strpos($html, '<!--', $i);
                if ($next === false) {
                    break;
                }

                $raw = self::nextRawTextElement($html, $i, $next);
                if ($raw !== null) {
                    $i = $raw;
                    continue;
                }

                $open = 1;
                $i    = $next + 4;
                continue;
            }
            $close = strpos($html, '-->', $i);
            if ($close === false) {
                break;
            }
            $open = 0;
            $i    = $close + 3;
        }

        return $open > 0 ? $html . '-->' : $html;
    }

    private static function nextRawTextElement(string $html, int $from, int $before): ?int
    {
        $best = null;
        foreach (self::RAW_TEXT_ELEMENTS as $name) {
            $pos = $from;
            while (($pos = stripos($html, '<' . $name, $pos)) !== false) {
                if ($pos >= $before) {
                    break;
                }
                $next = $html[$pos + \strlen($name) + 1] ?? '>';
                if ($next !== '>' && $next !== ' ' && $next !== "\t" && $next !== "\n" && $next !== "\r" && $next !== '/') {
                    $pos += \strlen($name) + 1;
                    continue;
                }
                if ($best === null || $pos < $best[0]) {
                    $best = [$pos, $name];
                }
                break;
            }
        }

        if ($best === null) {
            return null;
        }

        [$start, $name] = $best;

        $open = strpos($html, '>', $start);
        if ($open === false) {
            return \strlen($html);
        }

        $close = self::startOfCloseTag($html, $name, $open + 1);
        if ($close === null) {
            return \strlen($html);
        }

        $end = strpos($html, '>', $close);

        return $end === false ? \strlen($html) : $end + 1;
    }

    /**
     * @phpstan-param list<array{0:string,1:bool,2?:bool}> $segments
     * @phpstan-return list<array{0:string,1:bool}>
     */
    public static function parts(array $segments): array
    {
        $parts = [];
        foreach ($segments as $i => $segment) {
            if ($i > 0) {
                self::addPart($parts, "\n", false);
            }
            self::addPart($parts, $segment[1] ? self::stamp($segment[0]) : $segment[0], $segment[2] ?? false);
        }

        return $parts;
    }

    /** @phpstan-param list<array{0:string,1:bool}> $parts */
    private static function addPart(array &$parts, string $text, bool $owners): void
    {
        if ($text === '') {
            return;
        }
        $last = array_key_last($parts);
        if ($last !== null && $parts[$last][1] === $owners) {
            $parts[$last][0] .= $text;

            return;
        }
        $parts[] = [$text, $owners];
    }

    /** @phpstan-param list<array{0:string,1:bool,2?:bool}> $segments */
    public static function assemble(array $segments): string
    {
        $out = [];
        foreach ($segments as [$text, $stampable]) {
            $out[] = $stampable ? self::stamp($text) : $text;
        }

        return implode("\n", $out);
    }

    public static function stamp(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $out = '';
        $len = strlen($html);
        $i   = 0;

        while ($i < $len) {
            $lt = strpos($html, '<', $i);
            if ($lt === false) {
                $out .= substr($html, $i);
                break;
            }
            $out .= substr($html, $i, $lt - $i);
            $i    = $lt;

            if (substr($html, $i, 4) === '<!--') {
                $close = strpos($html, '-->', $i + 4);
                $stop  = $close === false ? $len : $close + 3;
                $out  .= substr($html, $i, $stop - $i);
                $i     = $stop;
                continue;
            }

            if (substr($html, $i, 9) === '<![CDATA[') {
                $close = strpos($html, ']]>', $i + 9);
                $stop  = $close === false ? $len : $close + 3;
                $out  .= substr($html, $i, $stop - $i);
                $i     = $stop;
                continue;
            }

            if (preg_match('/^<([a-zA-Z][a-zA-Z0-9:._-]*)/', substr($html, $i, 64), $m) !== 1) {
                $out .= '<';
                $i++;
                continue;
            }

            $tagEnd = self::endOfOpenTag($html, $i);
            if ($tagEnd === null) {
                $out .= '<';
                $i++;
                continue;
            }

            $out .= self::withMarkAttribute(substr($html, $i, $tagEnd - $i), strlen($m[0]));
            $i    = $tagEnd;

            $name = strtolower($m[1]);
            if (in_array($name, self::RAW_TEXT_ELEMENTS, true)) {
                $stop = self::startOfCloseTag($html, $name, $i) ?? $len;
                $out .= substr($html, $i, $stop - $i);
                $i    = $stop;
            }
        }

        return $out;
    }

    public static function tagHasMarkAttribute(string $tag): bool
    {
        if (preg_match('/^<([a-zA-Z][a-zA-Z0-9:._-]*)/', $tag, $m) !== 1) {
            return false;
        }

        return in_array(strtolower(self::MARK_ATTR), self::attributeNames($tag, strlen($m[0])), true);
    }

    public static function hasMarkedTag(string $html): bool
    {
        $found = preg_match_all(self::TAG_PATTERN, $html, $m);
        if ($found === false || $found === 0) {
            return false;
        }

        foreach ($m[0] as $tag) {
            if (self::tagHasMarkAttribute($tag)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return non-empty-list<array{0:int,1:int}> [marker offset, offset just past it]
     */
    public static function namedStartsBefore(string $mask, int $first, int $end): array
    {
        $marker     = self::blockStart();
        $candidates = [[$first, $first + \strlen($marker)]];
        for ($at = $first; ($at = strpos($mask, $marker, $at + 1)) !== false && $at < $end;) {
            $candidates[] = [$at, $at + \strlen($marker)];
        }

        return $candidates;
    }

    /**
     * @param int $firstBody offset just past the FIRST candidate's own `-->`
     * @return non-empty-list<array{0:int,1:int}> [marker offset, offset just past its `-->`]
     */
    public static function quietStartsBefore(string $mask, int $first, int $firstBody, int $end): array
    {
        $candidates = [[$first, $firstBody]];
        for ($at = $first; ($at = strpos($mask, self::QUIET_START_OPEN, $at + 1)) !== false && $at < $end;) {
            $close = strpos($mask, '-->', $at + \strlen(self::QUIET_START_OPEN));
            if ($close === false || $close > $end) {
                break;
            }
            $candidates[] = [$at, $close + \strlen('-->')];
        }

        return $candidates;
    }

    /**
     * @param non-empty-list<array{0:int,1:int}> $candidates [marker offset, offset just past it],
     *                                                       ascending, each beginning before $end
     * @param string                             $mask       the masked copy, so an offset still indexes the original
     */
    public static function openingStart(string $mask, array $candidates, int $end): int
    {
        $last = \count($candidates) - 1;

        foreach ($candidates as $i => [$start, $body]) {
            $to = self::untilNextMarker($mask, $body, $i < $last ? $candidates[$i + 1][0] : $end);
            if ($to > $body && self::hasMarkedTag(substr($mask, $body, $to - $body))) {
                return $start;
            }
        }

        return $candidates[$last][0];
    }

    private static function untilNextMarker(string $mask, int $from, int $limit): int
    {
        $search = min(max($from, 0), \strlen($mask));
        $stop   = $limit;
        foreach ([self::blockStart(), self::blockEnd(), self::QUIET_START_OPEN, self::QUIET_END] as $marker) {
            $at = strpos($mask, $marker, $search);
            if ($at !== false && $at < $stop) {
                $stop = $at;
            }
        }

        return $stop;
    }

    private static function endOfOpenTag(string $html, int $start): ?int
    {
        $len         = strlen($html);
        $quote       = '';
        $expectValue = false;
        $inUnquoted  = false;

        for ($j = $start + 1; $j < $len; $j++) {
            $c = $html[$j];

            if ($quote !== '') {
                if ($c === $quote) {
                    $quote = '';
                }
                continue;
            }
            if ($c === '>') {
                return $j + 1;
            }
            $isSpace = $c === ' ' || $c === "\t" || $c === "\n" || $c === "\r" || $c === "\f";

            if ($expectValue) {
                if ($isSpace) {
                    continue;
                }
                $expectValue = false;
                if ($c === '"' || $c === "'") {
                    $quote = $c;
                    continue;
                }
                $inUnquoted = true;
                continue;
            }
            if ($inUnquoted) {
                if ($isSpace) {
                    $inUnquoted = false;
                }
                continue;
            }
            if ($c === '=') {
                $expectValue = true;
            }
        }

        return null;
    }

    private static function startOfCloseTag(string $html, string $name, int $from): ?int
    {
        $needle = '</' . $name;
        $len    = strlen($needle);
        for ($pos = $from;; $pos = $pos + 1) {
            $pos = stripos($html, $needle, $pos);
            if ($pos === false) {
                return null;
            }
            $next = $html[$pos + $len] ?? '>';
            if ($next === '>' || $next === ' ' || $next === "\t" || $next === "\n" || $next === "\r") {
                return $pos;
            }
        }
    }

    private static function withMarkAttribute(string $tag, int $nameEnd): string
    {
        if (in_array(strtolower(self::MARK_ATTR), self::attributeNames($tag, $nameEnd), true)) {
            return $tag;
        }

        return substr($tag, 0, $nameEnd) . ' ' . self::MARK_ATTR . substr($tag, $nameEnd);
    }

    /**
     * @return list<string>
     */
    private static function attributeNames(string $tag, int $nameEnd): array
    {
        $names = [];
        $name  = '';
        $len   = strlen($tag);
        $quote = '';
        $expectValue = false;
        $inUnquoted  = false;

        for ($j = $nameEnd; $j < $len; $j++) {
            $c = $tag[$j];

            if ($quote !== '') {
                if ($c === $quote) {
                    $quote = '';
                }
                continue;
            }
            $isSpace = $c === ' ' || $c === "\t" || $c === "\n" || $c === "\r" || $c === "\f";

            if ($expectValue) {
                if ($isSpace) {
                    continue;
                }
                $expectValue = false;
                if ($c === '"' || $c === "'") {
                    $quote = $c;
                    continue;
                }
                $inUnquoted = true;
                continue;
            }
            if ($inUnquoted) {
                if ($isSpace) {
                    $inUnquoted = false;
                }
                continue;
            }
            if ($c === '=' || $isSpace || $c === '>' || $c === '/') {
                if ($name !== '') {
                    $names[] = strtolower($name);
                    $name    = '';
                }
                if ($c === '=') {
                    $expectValue = true;
                }
                continue;
            }
            $name .= $c;
        }
        if ($name !== '') {
            $names[] = strtolower($name);
        }

        return $names;
    }
}
