<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressServedSitemap;

defined('ABSPATH') or die;

return new Organ(
    name: 'sitemap',
    host: [
        Sitemap::class => static fn (WordPressContainer $container): Sitemap => $container->sitemap()
            ?? WordPressServedSitemap::build($container->sitemapSource(), $container->settings()->settings(), $container->extensions(), $container->request()),
    ],
    hooks: static function (WordPressContainer $container): void {
        add_filter('wp_sitemaps_enabled', static fn (mixed $enabled): bool => $container->servedSitemap()->wordPressSitemaps((bool) $enabled), PHP_INT_MAX);
        add_filter('do_parse_request', static fn (mixed $parse): bool => $container->servedSitemap()->answer((bool) $parse), 10);
    },
);
