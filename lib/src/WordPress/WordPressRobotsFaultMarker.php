<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Served\RobotsFaultMarkerPort;

defined('ABSPATH') or die;

final class WordPressRobotsFaultMarker implements RobotsFaultMarkerPort
{
    public const OPTION = 'aiboost_robots_fault';

    public function isSet(): bool
    {
        return get_option(self::OPTION, '') === '1';
    }

    public function set(): void
    {
        update_option(self::OPTION, '1', false);
    }

    public function clear(): void
    {
        delete_option(self::OPTION);
    }
}
