<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

final class BulkVisibility
{
    public const WINDOW_NONE = 'none';

    public const WINDOW_LIVE = 'live';

    public const WINDOW_RECENT = 'recent';

    /**
     * @param list<int> $guestLevels view levels an anonymous visitor holds; [] = unknown
     */
    private function __construct(
        public readonly string $window,
        public readonly array $guestLevels,
        public readonly bool $requireContainerVisible,
        public readonly int $recentDays = 0
    ) {
    }

    /** @param list<int> $guestLevels */
    public static function forSitemap(array $guestLevels, bool $requireContainerVisible = false): self
    {
        return new self(self::WINDOW_LIVE, self::clean($guestLevels), $requireContainerVisible);
    }

    /** @param list<int> $guestLevels */
    public static function forRecent(array $guestLevels, int $days, bool $requireContainerVisible = false): self
    {
        return new self(self::WINDOW_RECENT, self::clean($guestLevels), $requireContainerVisible, max(1, $days));
    }

    /** @param list<int> $guestLevels */
    public static function withoutWindow(array $guestLevels): self
    {
        return new self(self::WINDOW_NONE, self::clean($guestLevels), false);
    }

    /**
     * @return list<int>|null
     */
    public function accessLevels(): ?array
    {
        return $this->guestLevels === [] ? null : $this->guestLevels;
    }

    /** @param list<int> $levels @return list<int> */
    private static function clean(array $levels): array
    {
        $out = [];
        foreach ($levels as $level) {
            $id = (int) $level;
            if ($id > 0 && !\in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        sort($out);

        return $out;
    }
}
