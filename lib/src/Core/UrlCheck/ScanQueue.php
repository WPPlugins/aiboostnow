<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

use AiBoost\V1\Core\Page\SitePath;
use AiBoost\V1\Core\Sitemap\SitemapItem;

defined('ABSPATH') or die;

final class ScanQueue
{
    /**
     * @phpstan-param iterable<SitemapItem> $items
     * @phpstan-param list<string>          $sefPrefixes the site's published SEF codes, [] when monolingual
     * @phpstan-return array{queue:list<array{url:string,kind:string,title:string}>,total:int,truncated:bool} every address up to the cap in the order listed; above it, the languages in turn
     */
    public static function of(iterable $items, int $cap, string $basePath = '', array $sefPrefixes = []): array
    {
        $listed     = [];
        $byLanguage = [];
        $total      = 0;
        foreach ($items as $item) {
            if ($item->loc === '') {
                continue;
            }
            ++$total;
            $row  = ['url' => $item->loc, 'kind' => $item->kind, 'title' => $item->title];
            $code = SitePath::splitSefCode((string) parse_url($item->loc, PHP_URL_PATH), $basePath, $sefPrefixes)[0];
            if ($total <= $cap) {
                $listed[] = $row;
            }
            if (\count($byLanguage[$code] ?? []) < $cap) {
                $byLanguage[$code][] = $row;
            }
        }

        return [
            'queue'     => $total > $cap ? self::inTurn($byLanguage, $cap) : $listed,
            'total'     => $total,
            'truncated' => $total > $cap,
        ];
    }

    /**
     * @phpstan-param array<string,list<array{url:string,kind:string,title:string}>> $byLanguage
     * @phpstan-return list<array{url:string,kind:string,title:string}>
     */
    private static function inTurn(array $byLanguage, int $cap): array
    {
        $queue = [];
        for ($turn = 0; \count($queue) < $cap; ++$turn) {
            foreach ($byLanguage as $rows) {
                if (isset($rows[$turn]) && \count($queue) < $cap) {
                    $queue[] = $rows[$turn];
                }
            }
        }

        return $queue;
    }
}
