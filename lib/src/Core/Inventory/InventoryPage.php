<?php

/**
 * @package     AiBoost\V1\Core\Inventory
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Inventory;

use AiBoost\V1\Core\Sitemap\SitemapItem;
use AiBoost\V1\Core\UrlCheck\UrlGrouping;

defined('ABSPATH') or die;

final class InventoryPage
{
    /**
     * @phpstan-param list<AddressRow>   $shown
     * @phpstan-param array<string,int>  $groups
     * @phpstan-param list<string>       $kinds
     */
    private function __construct(
        public readonly array $shown,
        public readonly int $total,
        public readonly int $found,
        public readonly array $groups,
        public readonly int $scanned,
        public readonly int $everScanned,
        public readonly array $kinds,
        public readonly int $handSet,
        public readonly string $newestReading
    ) {
    }

    /**
     * @phpstan-param iterable<AddressRow>              $rows
     * @phpstan-param array<string,array<string,mixed>> $measured address → stored verdict, with `checkedAt`
     */
    public static function of(iterable $rows, array $measured, string $search, string $kind, bool $handSet, string $group, int $offset, int $limit): self
    {
        $byUrl   = UrlGrouping::byUrl($measured);
        $needle  = $search === '' ? '' : mb_strtolower($search, 'UTF-8');
        $grouped = $group !== '' && \in_array($group, UrlGrouping::GROUPS, true);

        $groups   = ['all' => 0] + array_fill_keys(UrlGrouping::GROUPS, 0);
        $shown    = [];
        $matching = 0;
        $found    = 0;
        $scanned  = 0;
        $ever     = 0;
        $hand     = 0;
        $newest   = '';
        $present  = [];
        foreach ($rows as $row) {
            $in = $byUrl[$row->url] ?? null;
            ++$found;
            $ever += $in === null ? 0 : 1;
            $newest = max($newest, (string) ($measured[$row->url]['checkedAt'] ?? ''));
            $hand += $row->indexHandSet || $row->sitemapHandSet ? 1 : 0;
            $present[$row->kind] = true;

            if (!self::answers($row, $needle, $kind, $handSet)) {
                continue;
            }
            ++$groups['all'];
            foreach ($in ?? [] as $name) {
                ++$groups[$name];
            }
            $scanned += $in === null ? 0 : 1;

            if ($grouped && !\in_array($group, $in ?? [], true)) {
                continue;
            }
            if ($matching >= $offset && \count($shown) < $limit) {
                $shown[] = $row;
            }
            ++$matching;
        }

        return new self(
            shown:         $shown,
            total:         $matching,
            found:         $found,
            groups:        $groups,
            scanned:       $scanned,
            everScanned:   $ever,
            kinds:         array_values(array_filter(SitemapItem::KINDS, static fn (string $name): bool => isset($present[$name]))),
            handSet:       $hand,
            newestReading: $newest,
        );
    }

    private static function answers(AddressRow $row, string $needle, string $kind, bool $handSet): bool
    {
        if ($kind !== '' && $row->kind !== $kind) {
            return false;
        }
        if ($handSet && !$row->indexHandSet && !$row->sitemapHandSet) {
            return false;
        }

        return $needle === ''
            || str_contains(mb_strtolower($row->url, 'UTF-8'), $needle)
            || str_contains(mb_strtolower($row->title, 'UTF-8'), $needle);
    }
}
