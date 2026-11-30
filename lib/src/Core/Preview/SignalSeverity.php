<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

defined('ABSPATH') or die;

final class SignalSeverity
{
    public const PASS = 'pass';

    public const FAIL = 'fail';

    public const WARN = 'warn';

    public const INFO = 'info';

    /**
     * @var array<string,self::FAIL|self::WARN>
     */
    public const MISSING = [
        'https'      => self::FAIL,
        'title'      => self::FAIL,
        'h1'         => self::FAIL,
        'noindex'    => self::FAIL,

        'meta_desc'  => self::WARN,
        'canonical'  => self::WARN,
        'og'         => self::WARN,
        'schema'     => self::WARN,
        'img_alt'    => self::WARN,
        'robots_txt' => self::WARN,
        'sitemap'    => self::WARN,
    ];

    public const COULD_NOT_VERIFY = self::INFO;

    public static function missing(string $signal): string
    {
        return self::MISSING[$signal] ?? self::WARN;
    }

    public static function rank(string $level): int
    {
        return match ($level) {
            self::FAIL => 3,
            self::WARN => 2,
            self::INFO => 1,
            default    => 0,
        };
    }

    public static function worst(string $a, string $b): string
    {
        return self::rank($a) >= self::rank($b) ? $a : $b;
    }

    public static function levels(): array
    {
        return [self::FAIL, self::WARN, self::INFO, self::PASS];
    }
}
