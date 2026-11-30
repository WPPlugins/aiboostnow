<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Output\Marker;

defined('ABSPATH') or die;

final class PageWriters
{
    public const SCHEMA = 'schema';

    public const SOCIAL = 'social';

    public const TWITTER = 'twitter';

    public const ANALYTICS = 'analytics';

    public const FAMILIES = [self::SCHEMA, self::SOCIAL, self::TWITTER, self::ANALYTICS];

    /**
     * @param array<string,array{nameKey:string,evidence:string}> $found family => what was found
     */
    private function __construct(private readonly array $found, private readonly bool $attributable = true)
    {
    }

    public static function none(): self
    {
        return new self([], false);
    }

    /**
     * @param string $whole        the page exactly as it was served
     * @param string $stranger     the same page with OUR OWN block regions cut out —
     * @param bool   $canAttribute false when this page cannot tell our own
     */
    public static function read(string $whole, string $stranger, bool $canAttribute = true): self
    {
        if (trim($whole) === '' || !$canAttribute) {
            return new self([], $canAttribute && trim($whole) !== '');
        }

        $found = [];
        foreach ([...self::FAMILIES, ...array_keys(self::ofTrees())] as $family) {
            $hit = self::firstForeign($family, $stranger);
            if ($hit !== null) {
                $found[$family] = $hit;
            }
        }

        return new self($found, true);
    }

    public function canAttribute(): bool
    {
        return $this->attributable;
    }

    public function oursCount(string $family, string $whole, string $ourBlock): int
    {
        return \count(self::ours($family, $whole, $ourBlock));
    }

    /** @phpstan-return list<string> */
    public static function ours(string $family, string $whole, string $ourBlock): array
    {
        $seen = [];
        foreach (self::candidates($family, $whole) as [$openTag, $element]) {
            if (Marker::tagHasMarkAttribute($openTag)) {
                $seen[$element] = true;
            }
        }
        foreach (self::candidates($family, $ourBlock) as [, $element]) {
            $seen[$element] = true;
        }

        return array_map('strval', array_keys($seen));
    }

    /** @phpstan-return list<string> */
    public static function foreign(string $family, string $stranger): array
    {
        $out = [];
        foreach (self::candidates($family, $stranger) as [$openTag, $element]) {
            if (!Marker::tagHasMarkAttribute($openTag)) {
                $out[] = $element;
            }
        }

        return $out;
    }

    public function contested(string $family): bool
    {
        return isset($this->found[$family]);
    }

    public function nameKey(string $family): string
    {
        return $this->found[$family]['nameKey'] ?? '';
    }

    public function evidence(string $family): string
    {
        return $this->found[$family]['evidence'] ?? '';
    }

    /**
     * @return array{nameKey:string,evidence:string}|null
     */
    private static function firstForeign(string $family, string $stranger): ?array
    {
        $first = null;
        foreach (self::foreign($family, $stranger) as $whole) {
            $hit = ['nameKey' => WriterMarks::nameKey($family, $whole), 'evidence' => self::snippet($whole)];
            if ($hit['nameKey'] !== '') {
                return $hit;
            }
            $first ??= $hit;
        }

        return $first;
    }

    /**
     * @return list<array{0:string,1:string}>
     */
    private static function candidates(string $family, string $html): array
    {
        $noComments = (string) preg_replace('/<!--.*?-->/s', '', $html);
        $liveTags   = (string) preg_replace('#<script\b[^>]*>.*?</script\s*>#is', '', $noComments);
        $liveTags   = (string) preg_replace('#<style\b[^>]*>.*?</style\s*>#is', '', $liveTags);

        return match ($family) {
            self::SCHEMA    => self::scripts($noComments, static fn (string $open, string $body): bool
                => self::attrIs($open, 'type', 'application/ld+json', true)),
            self::ANALYTICS => self::scripts($noComments, static fn (string $open, string $body): bool
                => preg_match('#googletagmanager\.com/(?:gtag/js|gtm\.js)#i', $open . $body) === 1
                || preg_match('#connect\.facebook\.net/[^"\']*/fbevents\.js#i', $open . $body) === 1
                || preg_match('#\bgtag\s*\(\s*[\'"]config[\'"]#i', $body) === 1),
            self::SOCIAL    => self::metas($liveTags, 'property', 'og:'),
            self::TWITTER   => self::metas($liveTags, 'name', 'twitter:'),
            default         => isset(self::ofTrees()[$family]) ? (self::ofTrees()[$family]['find'])($liveTags) : [],
        };
    }

    /** @phpstan-return array<string,array{group:string,find:\Closure(string):list<array{0:string,1:string}>}> */
    public static function ofTrees(): array
    {
        $families = [];
        foreach (BuiltTrees::answering(PageWriterTree::class) as $tree) {
            $families += $tree->pageWriters();
        }

        return $families;
    }

    /**
     * @param \Closure(string,string):bool $wanted
     * @return list<array{0:string,1:string}>
     */
    private static function scripts(string $html, \Closure $wanted): array
    {
        $out = [];
        if (preg_match_all('#<script\b([^>]*)>(.*?)</script\s*>#is', $html, $m, PREG_SET_ORDER) >= 1) {
            foreach ($m as $script) {
                $open = '<script' . $script[1] . '>';
                if ($wanted($open, $script[2])) {
                    $out[] = [$open, $script[0]];
                }
            }
        }

        return $out;
    }

    /**
     * @return list<array{0:string,1:string}>
     */
    private static function metas(string $html, string $attr, string $prefix): array
    {
        $out = [];
        if (preg_match_all('#<meta\b[^>]*>#i', $html, $tags) >= 1) {
            foreach ($tags[0] as $tag) {
                $value = self::attr($tag, $attr) ?? ($attr === 'property' ? self::attr($tag, 'name') : null);
                if ($value !== null && stripos(trim($value), $prefix) === 0) {
                    $out[] = [$tag, $tag];
                }
            }
        }

        return $out;
    }

    public static function attrIs(string $tag, string $name, string $wanted, bool $prefix = false): bool
    {
        $value = self::attr($tag, $name);
        if ($value === null) {
            return false;
        }
        $value = strtolower(trim($value));

        return $prefix ? stripos($value, strtolower($wanted)) === 0 : $value === strtolower($wanted);
    }

    public static function attr(string $tag, string $name): ?string
    {
        $pattern = '#\b' . preg_quote($name, '#') . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>=`]+))#i';
        if (preg_match($pattern, $tag, $m) !== 1) {
            return null;
        }
        $value = $m[3] ?? '';
        if (($m[1] ?? '') !== '') {
            $value = $m[1];
        } elseif (($m[2] ?? '') !== '') {
            $value = $m[2];
        }

        return html_entity_decode(trim((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function snippet(string $text, int $max = 120): string
    {
        $flat = trim((string) preg_replace('/\s+/', ' ', $text));

        return mb_strlen($flat) > $max ? mb_substr($flat, 0, $max) . '…' : $flat;
    }
}
