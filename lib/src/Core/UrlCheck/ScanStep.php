<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

use AiBoost\V1\Core\Http\OwnOrigin;
use AiBoost\V1\Core\Http\SelfFetch;
use AiBoost\V1\Core\Preview\PageAnalysis;

defined('ABSPATH') or die;

final class ScanStep
{
    /**
     * @phpstan-param list<array{url:string,kind:string,title:string}>    $entries
     * @phpstan-param array{robots?:string,sitemap?:string,sitemaps?:int} $site
     * @phpstan-return list<array<string,mixed>>
     */
    public static function read(OwnOrigin $origin, array $entries, array $site, float $timeout): array
    {
        $rows = [];

        foreach ($entries as $entry) {
            $fetch = SelfFetch::guarded($entry['url'], $origin->guard(), $timeout, UrlCheck::MAX_HOPS);
            $row   = UrlCheck::assess($entry['url'], $fetch, $entry['kind'], $entry['title'])->toArray();

            $row['checks'] = $fetch['status'] === 'ok'
                ? PageAnalysis::assess(['url' => (string) $fetch['url'], 'html' => (string) $fetch['body'], 'headers' => $fetch['headers']], $site)['checks']
                : [];

            $rows[] = $row;
        }

        return $rows;
    }
}
