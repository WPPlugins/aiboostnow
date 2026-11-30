<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapPlanResult
{
    /**
     * @param list<SitemapEntry> $entries
     * @param list<string>       $unusableSamples up to 20 addresses the router could not resolve
     */
    public function __construct(
        public readonly array $entries,
        public readonly int $seen,
        public readonly int $droppedOff,
        public readonly int $droppedExcluded,
        public readonly int $droppedShape,
        public readonly int $droppedDuplicate,
        public readonly int $droppedSystem = 0,
        public readonly int $droppedCap = 0,
        public readonly array $unusableSamples = []
    ) {
    }

    /** @phpstan-param list<SitemapEntry> $entries */
    public function withEntries(array $entries, int $alsoExcluded = 0): self
    {
        return new self(
            entries:          $entries,
            seen:             $this->seen,
            droppedOff:       $this->droppedOff,
            droppedExcluded:  $this->droppedExcluded + $alsoExcluded,
            droppedShape:     $this->droppedShape,
            droppedDuplicate: $this->droppedDuplicate,
            droppedSystem:    $this->droppedSystem,
            droppedCap:       $this->droppedCap,
            unusableSamples:  $this->unusableSamples,
        );
    }

    public function count(): int
    {
        return \count($this->entries);
    }

    /** @return list<SitemapEntry> the slice a chunk file carries, 1-based chunk number */
    public function chunk(int $number, int $size): array
    {
        if ($number < 1 || $size < 1) {
            return [];
        }

        return array_values(\array_slice($this->entries, ($number - 1) * $size, $size));
    }

    /** @return array<string,int> the whole accounting, for a health row */
    public function accounting(): array
    {
        return [
            'seen'              => $this->seen,
            'published'         => $this->count(),
            'dropped_off'       => $this->droppedOff,
            'dropped_excluded'  => $this->droppedExcluded,
            'dropped_unusable'  => $this->droppedShape,
            'dropped_duplicate' => $this->droppedDuplicate,
            'dropped_system'    => $this->droppedSystem,
            'dropped_over_cap'  => $this->droppedCap,
        ];
    }
}
