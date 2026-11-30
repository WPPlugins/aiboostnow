<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

defined('ABSPATH') or die;

final class JsonLdExtractor
{
    /**
     * @return list<string>
     */
    public static function scripts(string $html): array
    {
        $out = [];
        if (
            preg_match_all(
                '~<script\b[^>]*type\s*=\s*["\']application/ld\+json["\'][^>]*>(.*?)</script>~is',
                $html,
                $m
            ) !== false
        ) {
            foreach ($m[1] as $raw) {
                $raw = trim($raw);
                if ($raw !== '') {
                    $out[] = $raw;
                }
            }
        }

        return $out;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function nodes(string $html): array
    {
        $nodes = [];
        foreach (self::scripts($html) as $raw) {
            $decoded = self::decodeJson($raw);
            if ($decoded === null) {
                continue;
            }
            foreach (self::flattenGraph($decoded) as $node) {
                if (\is_array($node) && $node !== []) {
                    $nodes[] = $node;
                }
            }
        }

        return $nodes;
    }

    public static function malformedCount(string $html): int
    {
        $bad = 0;
        foreach (self::scripts($html) as $raw) {
            if (self::decodeJson($raw) === null) {
                $bad++;
            }
        }

        return $bad;
    }

    /**
     * @param  array<string,mixed>|list<mixed> $decoded
     * @return list<mixed>
     */
    public static function flattenGraph(array $decoded): array
    {
        if (isset($decoded['@graph']) && \is_array($decoded['@graph'])) {
            return array_values($decoded['@graph']);
        }
        if ($decoded !== [] && array_is_list($decoded)) {
            return array_values($decoded);
        }

        return [$decoded];
    }

    /**
     * @param  array<string,mixed> $node
     * @return list<string>
     */
    public static function types(array $node): array
    {
        $type = $node['@type'] ?? ($node['type'] ?? '');
        $list = \is_array($type) ? $type : [$type];
        $out  = [];
        foreach ($list as $t) {
            if (!\is_string($t) || $t === '') {
                continue;
            }
            $t     = preg_replace('~^.*[/#:]~', '', $t) ?? $t;
            $out[] = strtolower(trim($t));
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $node
     */
    public static function pretty(array $node): string
    {
        $json = json_encode(
            $node,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $json === false ? '' : $json;
    }

    /** @return array<string,mixed>|list<mixed>|null */
    private static function decodeJson(string $raw): ?array
    {
        $decoded = json_decode($raw, true);
        if (\is_array($decoded)) {
            return $decoded;
        }
        $decoded = json_decode(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);

        return \is_array($decoded) ? $decoded : null;
    }
}
