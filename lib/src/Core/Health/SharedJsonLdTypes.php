<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Preview\JsonLdExtractor;

defined('ABSPATH') or die;

final class SharedJsonLdTypes
{
    public const NAMED = 'COM_AIBOOST_HEALTH_JSONLD_SHARED_TYPE_NAMED';

    public const UNNAMED = 'COM_AIBOOST_HEALTH_JSONLD_SHARED_TYPE_UNNAMED';

    /** @phpstan-param array<string,mixed> $settings */
    public static function row(string $group, string $title, Artefacts $seen, array $settings, string $listed = ''): ?HealthRow
    {
        if (!HealthRows::isOn($settings, 'enable_schema')) {
            return null;
        }

        $writers = [];
        $quotes  = [];
        $url     = '';
        foreach ($seen->pagesRead() as $page) {
            [$onPage, $quoted] = self::onPage($page->body());
            if ($onPage !== []) {
                $writers = array_merge_recursive($writers, $onPage);
                $quotes += $quoted;
                $url     = $url === '' ? $page->url : $url;
            }
        }

        if ($writers === []) {
            return null;
        }

        $name                = self::writerOfThemAll($writers);
        $name                = $name !== '' ? $name : $listed;
        [$sentence, $params] = WriterMarks::sentence($name, self::UNNAMED, self::NAMED, ['type' => implode(', ', array_keys($writers))]);

        return new HealthRow($group, Verdict::WARN, $title, $sentence, $params, $quotes[$name] ?? (string) reset($quotes), $url);
    }

    /** @phpstan-return array{0:array<string,list<string>>,1:array<string,string>} shared type => its writers, writer => a quote */
    private static function onPage(string $body): array
    {
        $ours = [];
        foreach (PageWriters::ours(PageWriters::SCHEMA, $body, HealthRows::ourBlock($body)) as $element) {
            $ours = array_merge($ours, self::types($element));
        }

        $writers = [];
        $quotes  = [];
        foreach (PageWriters::foreign(PageWriters::SCHEMA, HealthRows::withoutOurBlock($body)) as $element) {
            $shared = array_intersect(self::types($element), $ours);
            if ($shared === []) {
                continue;
            }

            $name = WriterMarks::nameKey(PageWriters::SCHEMA, $element);
            foreach ($shared as $type) {
                $writers[$type][] = $name;
            }
            $quotes[$name] ??= PageWriters::snippet($element);
        }

        return [$writers, $quotes];
    }

    /** @phpstan-param array<string,list<string>> $writers */
    private static function writerOfThemAll(array $writers): string
    {
        $named = array_filter(array_intersect(...array_values($writers)));

        return (string) reset($named);
    }

    /** @phpstan-return list<string> */
    private static function types(string $element): array
    {
        $decoded = json_decode((string) preg_replace('#^<script\b[^>]*>|</script\s*>$#i', '', $element), true);
        if (!\is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach (JsonLdExtractor::flattenGraph($decoded) as $node) {
            foreach (\is_array($node) ? (array) ($node['@type'] ?? []) : [] as $type) {
                if (\is_string($type) && $type !== '') {
                    $out[] = $type;
                }
            }
        }

        return array_values(array_unique($out));
    }
}
