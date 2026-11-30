<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

defined('ABSPATH') or die;

final class OtherLanguageLinks
{
    private const LINK_TAG = '#<link\b(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>#i';

    /**
     * @phpstan-param array<array-key,mixed> $links  the head's links, href => relation, relType, attribs
     * @phpstan-param array<array-key,mixed> $custom the head's custom tags
     */
    public static function count(array $links, array $custom): int
    {
        $found = \count($links) - \count(self::linksWithout($links));
        foreach ($custom as $tag) {
            $found += \count(self::languageTags(\is_string($tag) ? $tag : ''));
        }

        return $found;
    }

    /**
     * @phpstan-param array<array-key,mixed> $links
     * @phpstan-return array<array-key,mixed>
     */
    public static function linksWithout(array $links): array
    {
        return array_filter($links, static fn (mixed $link): bool => !self::isLanguageLink($link));
    }

    /**
     * @phpstan-param array<array-key,mixed> $custom
     * @phpstan-return list<string>
     */
    public static function customWithout(array $custom): array
    {
        $out = [];
        foreach ($custom as $tag) {
            $tag  = \is_string($tag) ? $tag : '';
            $kept = trim(str_replace(self::languageTags($tag), '', $tag));
            if ($kept !== '') {
                $out[] = $kept;
            }
        }

        return $out;
    }

    private static function isLanguageLink(mixed $link): bool
    {
        if (!\is_array($link) || strtolower((string) ($link['relType'] ?? 'rel')) !== 'rel') {
            return false;
        }

        $attribs  = \is_array($link['attribs'] ?? null) ? array_change_key_case($link['attribs']) : [];
        $hreflang = $attribs['hreflang'] ?? '';

        return self::isAlternate(\is_string($link['relation'] ?? null) ? $link['relation'] : '')
            && \is_string($hreflang) && trim($hreflang) !== '';
    }

    /** @phpstan-return list<string> */
    private static function languageTags(string $html): array
    {
        if (preg_match_all(self::LINK_TAG, $html, $tags) < 1) {
            return [];
        }

        return array_values(array_filter(
            $tags[0],
            static fn (string $tag): bool => self::isAlternate(self::attr($tag, 'rel')) && trim(self::attr($tag, 'hreflang')) !== ''
        ));
    }

    private static function isAlternate(string $relation): bool
    {
        return \in_array('alternate', preg_split('/\s+/', strtolower(trim($relation))) ?: [], true);
    }

    private static function attr(string $tag, string $name): string
    {
        $pattern = '#\s' . preg_quote($name, '#') . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>=`]+))#i';
        if (preg_match($pattern, $tag, $m) !== 1) {
            return '';
        }

        return ($m[1] ?? '') . ($m[2] ?? '') . ($m[3] ?? '');
    }
}
