<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class ResetWords
{
    public const OPERATOR = 'DELETE-ALL-SETTINGS';

    public const OWNER = 'reset-all';

    public static function scopeFor(string $typed): ?ResetScope
    {
        return match ($typed) {
            self::OPERATOR => ResetScope::Operator,
            self::OWNER    => ResetScope::Owner,
            default        => null,
        };
    }

    public static function arms(string $typed): bool
    {
        return self::scopeFor($typed) !== null;
    }
}
