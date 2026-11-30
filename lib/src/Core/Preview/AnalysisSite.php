<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

use AiBoost\V1\Core\Http\OwnOrigin;
use AiBoost\V1\Core\Http\SelfFetch;
use AiBoost\V1\Core\Served\RobotsTruth;
use AiBoost\V1\Core\Served\SiteFilesPort;
use AiBoost\V1\Core\Sitemap\SitemapFacts;

defined('ABSPATH') or die;

final class AnalysisSite
{
    /** @phpstan-return array{robots:string,sitemap:string,sitemaps:int} */
    public static function read(OwnOrigin $origin, SiteFilesPort $files): array
    {
        $body = $files->read('robots.txt');

        [$robots, $body] = match (true) {
            $body !== null               => ['served', $body],
            $files->exists('robots.txt') => ['unknown', null],
            default                      => self::served($origin),
        };

        $truth    = $body === null ? RobotsTruth::notServed() : RobotsTruth::fromFile($body);
        $declared = $truth->isServed() ? $truth->sitemaps() : [];

        if ($declared !== []) {
            return ['robots' => $robots, 'sitemap' => 'declared', 'sitemaps' => \count($declared)];
        }

        $res = SelfFetch::guarded($origin->url('sitemap.xml'), $origin->guard(), 10.0, 5);
        $ok  = $res['status'] === 'ok';

        $sitemap = match (true) {
            $ok && (int) $res['http'] === 200 && SitemapFacts::isSitemap((string) $res['body']) => 'available',
            $ok && (int) $res['http'] === 200                                                   => 'missing',
            $res['status'] === 'failed' && $res['http'] === 404                                 => 'missing',
            default                                                                             => 'unknown',
        };

        return ['robots' => $robots, 'sitemap' => $sitemap, 'sitemaps' => 0];
    }

    /** @phpstan-return array{0:string,1:?string} */
    private static function served(OwnOrigin $origin): array
    {
        $res  = SelfFetch::guarded($origin->url('robots.txt'), $origin->guard(), 10.0, 5);
        $body = (string) $res['body'];

        return match (true) {
            $res['status'] === 'ok' && !str_starts_with(ltrim($body), '<')            => ['served', $body],
            $res['status'] === 'ok', $res['status'] === 'failed' && $res['http'] === 404 => ['missing', null],
            default                                                                    => ['unknown', null],
        };
    }
}
