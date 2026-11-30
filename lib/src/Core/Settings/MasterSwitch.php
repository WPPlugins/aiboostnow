<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class MasterSwitch
{
    public const KEY = 'master_output_disabled';

    /**
     * @param array<string,mixed> $settings
     */
    public static function isSilent(array $settings): bool
    {
        $raw = $settings[self::KEY] ?? '';

        return \in_array(\is_scalar($raw) ? (string) $raw : '', ['1', 'true', 'on', 'yes'], true);
    }
}
