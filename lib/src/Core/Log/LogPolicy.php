<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

final class LogPolicy
{
    public const KEY_ENABLED = 'error_log_enabled';

    public const RETENTION_DAYS = 30;
    public const RETENTION_ROWS = 1000;

    public const MAX_MESSAGE = 1000;
    public const MAX_CONTEXT = 8000;
    public const MAX_SOURCE  = 100;

    /**
     * @param array<string,mixed> $settings the settings blob, as read
     */
    public static function enabled(array $settings): bool
    {
        return (string) ($settings[self::KEY_ENABLED] ?? '1') !== '0';
    }
}
