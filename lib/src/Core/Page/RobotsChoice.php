<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

final class RobotsChoice
{
    public const DEFAULT = 'default';

    public const INDEX_FOLLOW = 'index_follow';

    public const NOINDEX_FOLLOW = 'noindex_follow';

    public const INDEX_NOFOLLOW = 'index_nofollow';

    public const NOINDEX_NOFOLLOW = 'noindex_nofollow';

    private const STORED = [
        self::DEFAULT          => '',
        self::INDEX_FOLLOW     => 'index, follow',
        self::NOINDEX_FOLLOW   => 'noindex, follow',
        self::INDEX_NOFOLLOW   => 'index, nofollow',
        self::NOINDEX_NOFOLLOW => 'noindex, nofollow',
    ];

    public const STATES = [
        self::DEFAULT,
        self::INDEX_FOLLOW,
        self::NOINDEX_FOLLOW,
        self::INDEX_NOFOLLOW,
        self::NOINDEX_NOFOLLOW,
    ];

    public static function isState(string $state): bool
    {
        return \in_array($state, self::STATES, true);
    }

    public static function fromStored(string $stored): string
    {
        $value = strtolower(trim($stored));

        if ($value === '') {
            return self::DEFAULT;
        }
        if (str_contains($value, 'none')) {
            return self::NOINDEX_NOFOLLOW;
        }
        if (str_contains($value, 'all')) {
            return self::INDEX_FOLLOW;
        }
        if (!str_contains($value, 'index') && !str_contains($value, 'follow')) {
            return self::DEFAULT;
        }

        if (str_contains($value, 'noindex')) {
            return str_contains($value, 'nofollow') ? self::NOINDEX_NOFOLLOW : self::NOINDEX_FOLLOW;
        }

        return str_contains($value, 'nofollow') ? self::INDEX_NOFOLLOW : self::INDEX_FOLLOW;
    }

    public static function isHandSet(string $stored): bool
    {
        return trim($stored) !== '';
    }

    public static function apply(string $state): string
    {
        return self::STORED[$state] ?? '';
    }

    public static function indexes(string $state): bool
    {
        return $state === self::INDEX_FOLLOW || $state === self::INDEX_NOFOLLOW;
    }

    public static function siteDefault(string $stored): string
    {
        $state = self::fromStored($stored);

        return $state === self::DEFAULT ? self::INDEX_FOLLOW : $state;
    }

    public static function defaultGives(string $siteRobots, bool $rulesIndex): string
    {
        $state = self::siteDefault($siteRobots);

        if (!$rulesIndex && self::indexes($state)) {
            $state = $state === self::INDEX_NOFOLLOW ? self::NOINDEX_NOFOLLOW : self::NOINDEX_FOLLOW;
        }

        return self::STORED[$state];
    }
}
