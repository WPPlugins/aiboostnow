<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Ai\AiSettings;
use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

final class AiSearchSwitchOnPolicy
{
    public const STAMP = 'ai_search_switch_on';

    public const BY_AI_BOOST = 'aiboost';

    public const BY_OWNER = 'owner';

    private const ROBOTS_TAB = 'robots';

    /** @var list<string> */
    private const STATED = ['content_signal_search', 'content_signal_ai_input'];

    /**
     * @phpstan-param  array<string,mixed> $settings
     * @phpstan-return array<string,mixed>
     */
    public static function apply(array $settings): array
    {
        if (\array_key_exists(self::STAMP, $settings)) {
            return $settings;
        }

        $settings['enable_robots']          = '1';
        $settings['enable_content_signals'] = '1';

        foreach (self::STATED as $key) {
            $value = $settings[$key] ?? AiSettings::SIGNAL_UNSET;
            if ($value !== 'yes' && $value !== 'no') {
                $settings[$key] = 'yes';
            }
        }

        $settings[self::STAMP] = self::BY_AI_BOOST;

        return $settings;
    }

    /** @phpstan-param array<string,mixed> $settings */
    public static function switchedOnByAiBoost(array $settings): bool
    {
        return ($settings[self::STAMP] ?? null) === self::BY_AI_BOOST;
    }

    /**
     * @phpstan-param  array<string,mixed> $before what the write was decided from
     * @phpstan-param  array<string,mixed> $after  what is about to be written
     * @phpstan-return array<string,mixed>
     */
    public static function settledBy(array $before, array $after): array
    {
        if (!self::switchedOnByAiBoost($before)) {
            return $after;
        }

        foreach ($after as $key => $value) {
            $field = Registry::find((string) $key);
            if ($field === null || $field->tab !== self::ROBOTS_TAB) {
                continue;
            }
            $was = \array_key_exists($key, $before) ? $before[$key] : $field->default;
            if ($field->coerce(self::text($was)) !== $field->coerce(self::text($value))) {
                $after[self::STAMP] = self::BY_OWNER;

                return $after;
            }
        }

        return $after;
    }

    private static function text(mixed $value): string
    {
        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }

        return \is_scalar($value) ? (string) $value : '';
    }
}
