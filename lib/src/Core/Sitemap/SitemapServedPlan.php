<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Page\IndexabilityPolicy;

defined('ABSPATH') or die;

final class SitemapServedPlan
{
    private const TAKEN_BY_A_VERSION = 2;

    public const READ_AHEAD = 1000;

    public const READS_TO_COVER_THE_LIST = 16;

    private int $readTo = 0;

    /**
     * @phpstan-param list<SitemapEntry>                $entries
     * @phpstan-param list<SitemapLanguageVersionsPort> $ports
     * @phpstan-param array<int,int|list<int>>          $listed
     * @phpstan-param array<int,bool>                   $itemsTakenByAVersion
     */
    private function __construct(
        private readonly SitemapPlanResult $kept,
        private readonly array $entries,
        private readonly array $ports,
        private readonly array $listed,
        private readonly int $count,
        private readonly array $itemsTakenByAVersion,
        private readonly bool $knowsItems
    ) {
    }

    /**
     * @phpstan-param list<SitemapLanguageVersionsPort> $ports
     * @phpstan-param array<string,bool>                $excluded
     * @phpstan-param list<SitemapItem>                 $items
     */
    public static function of(SitemapPlanResult $kept, array $ports, array $excluded, ?IndexabilityPolicy $indexability, array $items = []): self
    {
        $entries = $kept->entries;
        if ($ports === []) {
            return new self($kept, $entries, [], [], \count($entries), [], true);
        }

        $taken  = null;
        $count  = \count($entries);
        $listed = [];
        foreach ($entries as $position => $entry) {
            $offered  = 0;
            $accepted = [];
            foreach ($ports as $port) {
                foreach ($port->addressesOf($entry) as $loc) {
                    $taken ??= self::keysOf($entries);
                    $address = UrlShape::normalise($loc);
                    $key     = self::key($address);
                    $hidden  = $indexability?->pathIsExcluded((string) parse_url($loc, PHP_URL_PATH)) ?? false;
                    ++$offered;
                    if (!isset($taken[$key]) && !isset($excluded[$address]) && $count < SitemapSplit::HARD_URL_CAP && !$hidden) {
                        $taken[$key] = self::TAKEN_BY_A_VERSION;
                        ++$count;
                        $accepted[] = $key;
                    }
                }
            }
            if ($accepted !== []) {
                $listed[$position] = \count($accepted) === $offered ? $offered : $accepted;
            }
        }

        $itemsTakenByAVersion = [];
        if ($listed !== []) {
            foreach ($items as $item) {
                $key = self::key(UrlShape::normalise($item->loc));
                if (($taken[$key] ?? null) === self::TAKEN_BY_A_VERSION) {
                    $itemsTakenByAVersion[$key] = true;
                }
            }
        }

        return new self($kept, $entries, $ports, $listed, $count, $itemsTakenByAVersion, $items !== [] || $listed === []);
    }

    /**
     * @phpstan-param list<SitemapEntry> $entries
     * @phpstan-return array<int,bool|int>
     */
    private static function keysOf(array $entries): array
    {
        $out = [];
        foreach ($entries as $entry) {
            $out[self::key(UrlShape::normalise($entry->loc))] = true;
        }

        return $out;
    }

    private static function key(string $address): int
    {
        return (int) (unpack('J', hash('xxh64', $address, true)) ?: [1 => 0])[1];
    }

    /** @phpstan-param int|list<int> $listedVersions how many of an entry's versions are listed, or which, when not all */
    private static function versionCount(int|array $listedVersions): int
    {
        return \is_array($listedVersions) ? \count($listedVersions) : $listedVersions;
    }

    private function versionCountAt(int $at): int
    {
        return self::versionCount($this->listed[$at] ?? 0);
    }

    public function count(): int
    {
        return $this->count;
    }

    /** @phpstan-return list<SitemapEntry> */
    public function versionsAt(int $at): array
    {
        $listedVersions = $this->listed[$at] ?? 0;
        if ($listedVersions === 0) {
            return [];
        }

        $wanted = \is_array($listedVersions) ? array_flip($listedVersions) : null;
        $entry  = $this->entries[$at];
        $out    = [];
        foreach ($this->ports as $port) {
            foreach ($port->versionsOf($entry) as $version) {
                if ($version->kind !== $entry->kind || $version->id !== $entry->id || \count($out) >= self::versionCount($listedVersions)) {
                    continue;
                }
                $key = self::key(UrlShape::normalise($version->loc));
                if ($wanted === null || isset($wanted[$key])) {
                    $out[] = $version;
                    unset($wanted[$key]);
                }
            }
        }

        return $out;
    }

    public function knowsItems(): bool
    {
        return $this->knowsItems;
    }

    public function isAnItemsAddress(string $loc): bool
    {
        return isset($this->itemsTakenByAVersion[self::key(UrlShape::normalise($loc))]);
    }

    /** @phpstan-return \Generator<int,SitemapEntry> */
    public function entries(int $from = 0, int $to = PHP_INT_MAX): \Generator
    {
        $position = 0;
        $ahead    = -1;
        foreach ($this->entries as $at => $entry) {
            if ($position >= $to) {
                return;
            }
            $span = 1 + $this->versionCountAt($at);
            if ($position + $span <= $from) {
                $position += $span;
                continue;
            }
            $end = $position + $span;
            if ($position >= $from) {
                yield $position => $entry;
            }
            ++$position;
            if ($span > 1 && $at >= $ahead) {
                $ahead = $this->readAhead($at, $position, $to);
            }
            foreach ($span > 1 ? $this->versionsAt($at) : [] as $version) {
                if ($position >= $to) {
                    return;
                }
                if ($position >= $from) {
                    yield $position => $version;
                }
                ++$position;
            }
            $position = $end;
        }
    }

    public function readVersionsAheadOf(int $at): void
    {
        if ($at >= $this->readTo) {
            $this->readTo = $this->readAhead($at, 0, PHP_INT_MAX, (int) ceil(\count($this->listed) / self::READS_TO_COVER_THE_LIST));
        }
    }

    private function readAhead(int $at, int $position, int $to, int $size = self::READ_AHEAD): int
    {
        $ports = array_filter($this->ports, static fn (SitemapLanguageVersionsPort $port): bool => $port instanceof SitemapLanguageVersionsReadAheadPort);
        if ($ports === []) {
            return PHP_INT_MAX;
        }

        $batch = [];
        $count = \count($this->entries);
        for ($next = $at; $next < $count && \count($batch) < $size && $position < $to; ++$next) {
            $span = $this->versionCountAt($next);
            if ($span > 0) {
                $batch[] = $this->entries[$next];
            }
            $position += $next === $at ? $span : 1 + $span;
        }

        foreach ($ports as $port) {
            $port->readAhead($batch);
        }

        return $next;
    }

    /** @phpstan-return list<string> */
    public function newestLastmods(int $size): array
    {
        $out      = [];
        $position = 0;
        foreach ($this->entries as $at => $entry) {
            $span = 1 + $this->versionCountAt($at);
            for ($n = 0; $n < $span; ++$n, ++$position) {
                $chunk = intdiv($position, $size);
                $out[$chunk] ??= '';
                if ($entry->lastmod !== '' && $entry->lastmod > $out[$chunk]) {
                    $out[$chunk] = $entry->lastmod;
                }
            }
        }

        return array_values($out);
    }

    /** @phpstan-return array<string,int|list<int>> */
    public function holders(): array
    {
        $out = [];
        foreach (array_keys($this->listed) as $at) {
            $key       = $this->entries[$at]->kind . '#' . $this->entries[$at]->id;
            $out[$key] = isset($out[$key]) ? [...(array) $out[$key], $at] : $at;
        }

        return $out;
    }

    public function result(): SitemapPlanResult
    {
        if ($this->listed === []) {
            return $this->kept;
        }

        $entries = [];
        foreach ($this->entries() as $entry) {
            $entries[] = $entry;
        }

        return $this->kept->withEntries($entries);
    }
}
