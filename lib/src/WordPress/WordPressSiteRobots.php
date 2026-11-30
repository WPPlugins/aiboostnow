<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Page\SiteRobotsPort;

defined('ABSPATH') or die;

final class WordPressSiteRobots implements SiteRobotsPort
{
    public const DISCOURAGED = 'noindex, nofollow';

    public function siteRobots(): string
    {
        return (string) get_option('blog_public', '1') === '0' ? self::DISCOURAGED : '';
    }
}
