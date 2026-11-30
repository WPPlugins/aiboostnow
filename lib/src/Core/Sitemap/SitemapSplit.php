<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapSplit
{
    public const SAFE_CHUNK = 1000;

    public const GUARD_THRESHOLD = 2000;

    public const HARD_URL_CAP = 50000;

    public const MIN_CONFIGURABLE_LIMIT = 100;

    /**
     * @var list<int> 0 = automatic; a stored value off this list reads as 0, as Field::coerce writes it
     */
    public const LIMIT_OPTIONS = [0, 100, 250, 500, 1000];

    /** @return array<string,string> value => language key */
    public static function limitOptionKeys(): array
    {
        $out = [];
        foreach (self::LIMIT_OPTIONS as $value) {
            $out[(string) $value] = $value === 0
                ? 'AIBOOST_V1_SITEMAP_LIMIT_OPTION_AUTOMATIC'
                : 'AIBOOST_V1_SITEMAP_LIMIT_OPTION_' . $value;
        }

        return $out;
    }

    public static function offeredLimit(int $stored): int
    {
        return \in_array($stored, self::LIMIT_OPTIONS, true) ? $stored : 0;
    }

    public static function guardApplies(int $entryCount): bool
    {
        return $entryCount > self::GUARD_THRESHOLD;
    }

    public static function shouldUseIndex(int $entryCount, int $limit): bool
    {
        if (self::guardApplies($entryCount)) {
            return true;
        }

        if ($limit <= 0) {
            return false;
        }

        return $entryCount > max(self::MIN_CONFIGURABLE_LIMIT, $limit);
    }

    public static function chunkSize(int $entryCount, int $limit): int
    {
        $configured = $limit > 0 ? max(self::MIN_CONFIGURABLE_LIMIT, $limit) : self::SAFE_CHUNK;

        return self::guardApplies($entryCount) ? min($configured, self::SAFE_CHUNK) : $configured;
    }

    public static function chunkCount(int $entryCount, int $chunkSize): int
    {
        if ($entryCount <= 0 || $chunkSize <= 0) {
            return 0;
        }

        return (int) ceil($entryCount / $chunkSize);
    }
}
