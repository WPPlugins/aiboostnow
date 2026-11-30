<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

final class HeadFacts
{
    public static function liveMarkup(string $html): string
    {
        $out = (string) preg_replace('#<script\b[^>]*>.*?</script\s*>#is', '', $html);
        $out = (string) preg_replace('#<style\b[^>]*>.*?</style\s*>#is', '', $out);

        return (string) preg_replace('/<!--.*?-->/s', '', $out);
    }

    public static function title(string $html): string
    {
        $head = preg_split('#<body\b#i', self::liveMarkup($html), 2)[0] ?? '';
        if (preg_match('#<title\b[^>]*>(.*?)</title\s*>#is', $head, $m) !== 1) {
            return '';
        }

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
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

    /**
     * @return list<string>
     */
    public static function canonicalHrefs(string $html): array
    {
        $out = [];
        if (preg_match_all('#<link\b[^>]*>#i', self::liveMarkup($html), $tags) >= 1) {
            foreach ($tags[0] as $tag) {
                $rel = self::attr($tag, 'rel');
                if ($rel === null) {
                    continue;
                }
                $tokens = preg_split('/\s+/', strtolower(trim($rel))) ?: [];
                if (!\in_array('canonical', $tokens, true)) {
                    continue;
                }
                $href = self::attr($tag, 'href');
                if ($href !== null && $href !== '') {
                    $out[] = $href;
                }
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public static function metaRobots(string $html): array
    {
        $out = [];
        if (preg_match_all('#<meta\b[^>]*>#i', self::liveMarkup($html), $tags) >= 1) {
            foreach ($tags[0] as $tag) {
                $name = self::attr($tag, 'name');
                if ($name === null) {
                    continue;
                }
                $which = strtolower(trim($name));
                if ($which !== 'robots' && !str_ends_with($which, 'bot')) {
                    continue;
                }
                $content = self::attr($tag, 'content');
                if ($content !== null) {
                    $out[] = trim($content);
                }
            }
        }

        return $out;
    }

    /** @phpstan-return list<string> */
    public static function metaContents(string $html, string $name): array
    {
        $out = [];
        if (preg_match_all('#<meta\b[^>]*>#i', self::liveMarkup($html), $tags) >= 1) {
            foreach ($tags[0] as $tag) {
                $content = self::attr($tag, 'content');
                if ($content !== null && strcasecmp((string) self::attr($tag, 'name'), $name) === 0) {
                    $out[] = $content;
                }
            }
        }

        return $out;
    }

    public static function hidesPage(string $content): bool
    {
        return preg_match('/\b(?:noindex|none)\b/i', $content) === 1;
    }

    public static function sameAddress(string $a, string $b): bool
    {
        return self::normalise($a) === self::normalise($b) && self::normalise($a) !== '';
    }

    public static function normalise(string $url): string
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || empty($parts['host'])) {
            return '';
        }
        $path = rtrim((string) ($parts['path'] ?? '/'), '/');

        return strtolower((string) $parts['host']) . ($path === '' ? '/' : $path);
    }

    /**
     * @param  list<string> $headers
     * @return list<string>
     */
    public static function xRobotsTag(array $headers): array
    {
        $out = [];
        foreach ($headers as $line) {
            if (preg_match('~^X-Robots-Tag\s*:\s*(.*)$~i', trim((string) $line), $m) === 1) {
                $out[] = trim($m[1]);
            }
        }

        return $out;
    }

    public static function textLength(string $html): int
    {
        $text = strip_tags(self::liveMarkup($html));
        $text = (string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return mb_strlen(trim($text));
    }
}
