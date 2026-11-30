<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class WordPressLatestPosts
{
    public const ID = 2 ** 53 - 1;

    public const TITLE = 'AIBOOST_WP_LATEST_POSTS_HOME_PAGE';

    public static function areTheFrontPage(): bool
    {
        return get_option('show_on_front') !== 'page' || (int) get_option('page_on_front') <= 0;
    }

    public static function shown(): bool
    {
        return is_home() && self::areTheFrontPage();
    }

    public static function title(?TextProviderPort $text): string
    {
        return $text?->translate(self::TITLE) ?? self::TITLE;
    }

    public static function address(): string
    {
        return home_url('/');
    }
}
