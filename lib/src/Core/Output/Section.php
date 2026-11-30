<?php

/**
 * @package     AiBoost\V1\Core\Output
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Output;

defined('ABSPATH') or die;

enum Section: string
{
    case SCHEMA    = 'schema';
    case SOCIAL    = 'social';
    case AEO       = 'aeo';
    case ANALYTICS = 'analytics';
    case CODE      = 'code';

    /**
     * @return list<self>
     */
    public static function order(): array
    {
        return [self::SCHEMA, self::SOCIAL, self::AEO, self::CODE, self::ANALYTICS];
    }

    public function label(): string
    {
        return match ($this) {
            self::SCHEMA    => 'Schema.org',
            self::SOCIAL    => 'OpenGraph & Twitter',
            self::AEO       => 'AEO',
            self::ANALYTICS => 'Analytics',
            self::CODE      => 'Custom Code',
        };
    }

    public function isTrimmable(): bool
    {
        return $this !== self::CODE;
    }
}
