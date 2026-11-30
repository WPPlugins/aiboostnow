<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

enum Verdict: string
{
    case PASS              = 'pass';
    case FAIL              = 'fail';
    case WARN              = 'warn';
    case OFF               = 'off';
    case COULD_NOT_CONFIRM = 'could-not-confirm';

    public function isOff(): bool
    {
        return $this === self::OFF;
    }

    public function isActionable(): bool
    {
        return $this === self::FAIL || $this === self::WARN;
    }

    public function labelKey(): string
    {
        return match ($this) {
            self::PASS              => 'COM_AIBOOST_HEALTH_VERDICT_PASS',
            self::FAIL              => 'COM_AIBOOST_HEALTH_VERDICT_FAIL',
            self::WARN              => 'COM_AIBOOST_HEALTH_VERDICT_WARN',
            self::OFF               => 'COM_AIBOOST_HEALTH_VERDICT_OFF',
            self::COULD_NOT_CONFIRM => 'COM_AIBOOST_HEALTH_VERDICT_COULD_NOT_CONFIRM',
        };
    }

    public static function labelKeys(): array
    {
        return array_map(static fn (self $v): string => $v->labelKey(), self::cases());
    }
}
