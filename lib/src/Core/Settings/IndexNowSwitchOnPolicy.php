<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class IndexNowSwitchOnPolicy
{
    private const SWITCH = 'enable_indexnow';

    private const KEY = 'indexnow_key';

    /**
     * @phpstan-param  array<string,mixed> $before  what the write was decided from
     * @phpstan-param  array<string,mixed> $changed the keys this save writes, coerced
     * @phpstan-return array<string,mixed>
     */
    public static function keyed(array $before, array $changed): array
    {
        $switchedOn = ($changed[self::SWITCH] ?? null) === '1' && ($before[self::SWITCH] ?? '0') !== '1';
        if (!$switchedOn) {
            return $changed;
        }

        $key = ($changed + $before)[self::KEY] ?? '';
        if (is_scalar($key) && trim((string) $key) !== '') {
            return $changed;
        }

        $changed[self::KEY] = bin2hex(random_bytes(16));

        return $changed;
    }
}
