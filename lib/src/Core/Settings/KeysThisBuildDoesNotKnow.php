<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Manifest\RetiredSettingKeys;

defined('ABSPATH') or die;

final class KeysThisBuildDoesNotKnow
{
    public static function holds(string $key): bool
    {
        return !Registry::declaresOnAnyHost($key)
            && RetiredSettingKeys::retiredIn($key) === null
            && $key !== AiSearchSwitchOnPolicy::STAMP;
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return array<string,mixed>
     */
    public static function in(array $settings): array
    {
        return array_filter($settings, static fn (string|int $key): bool => self::holds((string) $key), ARRAY_FILTER_USE_KEY);
    }
}
