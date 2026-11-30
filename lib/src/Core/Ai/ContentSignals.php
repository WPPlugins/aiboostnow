<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

defined('ABSPATH') or die;

final class ContentSignals
{
    public const FIELD = 'Content-Signal';

    public const KEY_HEADING = 'AIBOOST_V1_CONTENT_SIGNALS_HEADING';

    public const EMITTED_KEYS = [self::KEY_HEADING];

    /**
     * @param array<string,mixed> $settings
     */
    public static function directiveValue(array $settings): string
    {
        if (!self::robotsFileIsManaged($settings)) {
            return '';
        }

        $stated = (new AiSettings($settings))->statedSignals();
        if ($stated === []) {
            return '';
        }

        $pairs = [];
        foreach (array_keys(AiSettings::SIGNALS) as $wire) {
            if (isset($stated[$wire])) {
                $pairs[] = $wire . '=' . $stated[$wire];
            }
        }

        return implode(', ', $pairs);
    }

    /** @param array<string,mixed> $settings */
    public static function isStated(array $settings): bool
    {
        return self::directiveValue($settings) !== '';
    }

    /** @phpstan-param array<string,mixed> $settings */
    private static function robotsFileIsManaged(array $settings): bool
    {
        $raw = $settings['enable_robots'] ?? '';

        return (\is_string($raw) || \is_int($raw) || \is_float($raw)) && (string) $raw === '1';
    }
}
