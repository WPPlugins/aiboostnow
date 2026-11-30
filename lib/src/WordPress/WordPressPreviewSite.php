<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Preview\PreviewSite;
use AiBoost\V1\Core\Served\RobotsPublisher;
use AiBoost\V1\Core\Served\SiteReach;

defined('ABSPATH') or die;

final class WordPressPreviewSite
{
    public const PAGE_LIMIT = 300;

    public static function of(WordPressContainer $container): PreviewSite
    {
        $files = $container->siteFiles();
        $root  = trim($files->pinnedBaseUrl());

        return new PreviewSite(
            $root !== '' ? $root : home_url('/'),
            $files,
            $container->request(),
            static function () use ($container): array {
                $read = $container->settings();

                return $read->isUnreadable() ? [] : $read->settings();
            },
            static fn (array $settings): SiteReach => $container->siteReach($settings),
            static fn (array $settings): RobotsPublisher => $container->robotsPublisher(),
            static fn (): array => self::pages(),
            static fn (string $url): string => self::editorOf($url)
        );
    }

    public static function editorOf(string $url): string
    {
        $id = url_to_postid($url);
        if ($id <= 0) {
            return '';
        }

        return (string) get_edit_post_link($id, 'raw');
    }

    /** @phpstan-return list<string> */
    private static function pages(): array
    {
        $urls  = [home_url('/')];
        $pages = get_posts([
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'has_password'     => false,
            'numberposts'      => self::PAGE_LIMIT,
            'orderby'          => 'menu_order',
            'order'            => 'ASC',
            'suppress_filters' => false,
        ]);
        foreach ($pages as $page) {
            $link = (string) get_permalink($page);
            if ($link !== '') {
                $urls[] = $link;
            }
        }

        return array_values(array_unique($urls));
    }
}
