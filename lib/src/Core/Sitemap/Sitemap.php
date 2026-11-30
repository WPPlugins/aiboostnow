<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Extensions\ClaimedAddresses;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Text\OwnerTextLanguagesPort;

defined('ABSPATH') or die;

final class Sitemap
{
    private ?SitemapPlanResult $plan = null;

    private ?SitemapServedPlan $served = null;

    /** @var ?list<SitemapItem> */
    private ?array $items = null;

    /** @var ?array<string,string> address => the reason of the port that leaves it out */
    private ?array $excluded = null;

    /** @var ?array<string,int|list<int>> */
    private ?array $holders = null;

    public function __construct(
        private readonly SitemapSettings $settings,
        private readonly SitemapSourcePort $source,
        private readonly ?IndexabilityPolicy $indexability = null,
        private readonly ExtensionSlots $extensions = new ExtensionSlots()
    ) {
    }

    private function planner(bool $applyContentToggles = true): SitemapPlan
    {
        return new SitemapPlan($this->settings, $this->indexability, $applyContentToggles);
    }

    public function isEnabled(): bool
    {
        return $this->settings->isEnabled();
    }

    public function document(SitemapRequest $request): ?string
    {
        if (!$this->isEnabled()) {
            return null;
        }

        return match ($request->kind) {
            SitemapRequest::MAIN  => $this->main(),
            SitemapRequest::INDEX => $this->index(),
            SitemapRequest::CHUNK => $this->chunk($request->chunk),
            SitemapRequest::ASKED => $this->answered($request->file),
            default               => null,
        };
    }

    public function planResult(): SitemapPlanResult
    {
        return $this->plan ??= $this->servedPlan()->result();
    }

    private function servedPlan(bool $withItems = false): SitemapServedPlan
    {
        if ($this->served !== null && (!$withItems || $this->served->knowsItems())) {
            return $this->served;
        }
        $this->holders = null;
        if ($withItems || $this->items !== null) {
            return $this->served = $this->servedOrder($this->planner()->build($this->items()), $this->items());
        }

        $plan = $this->planner()->build($this->servedAt($this->source->items()));

        return $this->served = $this->servedOrder($plan);
    }

    public function planWithNewestArticles(int $count): SitemapPlanResult
    {
        $source = $this->source;
        $dates  = $this->plan === null && $source instanceof SitemapArticlesOnDemandPort ? $source->articleDates() : null;
        if ($dates === null || !$source instanceof SitemapArticlesOnDemandPort) {
            return $this->planResult();
        }

        $pages = $source->itemsWithArticles([]);
        $items = $source->articleItemCount() + \count($pages);
        if ($items >= SitemapSplit::HARD_URL_CAP) {
            return $this->planResult();
        }
        $versionHolders = $source->allLanguagesArticleItemCount() + \count($pages);

        $newest = $this->newestFirst($dates);
        $pinned = [];
        foreach ($pages as $item) {
            [$kind, $id] = $item->contentIdentity();
            if ($kind === SitemapItem::KIND_ARTICLE && $id > 0) {
                $pinned[] = $id;
            }
        }

        $take = min(\count($newest), 2 * max($count, 0));
        while (true) {
            $chosen = \array_slice($newest, 0, $take);
            $built  = array_values(array_unique([...$chosen, ...$pinned]));
            $plan   = $this->docked($this->planner()->build($this->servedAt($source->itemsWithArticles($built))));

            if ($items + $versionHolders * $this->mostVersionsOfOneEntry($plan) >= SitemapSplit::HARD_URL_CAP) {
                return $this->planResult();
            }

            $claiming = array_diff(
                array_intersect($source->articlesAt(array_map(static fn (SitemapEntry $entry): string => $entry->loc, $plan->entries)), array_keys($dates)),
                $built
            );
            if ($claiming !== []) {
                $pinned = [...$pinned, ...array_values($claiming)];
                continue;
            }

            $listed = [];
            $wanted = array_flip($chosen);
            foreach ($plan->entries as $entry) {
                if ($entry->kind === SitemapItem::KIND_ARTICLE && isset($wanted[$entry->id])) {
                    $listed[$entry->id] = true;
                }
            }

            if (\count($listed) >= $count || $take >= \count($newest)) {
                return $plan;
            }
            $take = min(\count($newest), $take + max(4, 2 * ($count - \count($listed))));
        }
    }

    private function mostVersionsOfOneEntry(SitemapPlanResult $plan): int
    {
        if ($this->extensions->ports(SitemapLanguageVersionsPort::class) === []) {
            return 0;
        }

        $entries = [];
        foreach ($plan->entries as $entry) {
            $key           = $entry->kind . '#' . $entry->id;
            $entries[$key] = ($entries[$key] ?? 0) + 1;
        }

        return $entries === [] ? 0 : max($entries) - 1;
    }

    /** @phpstan-param array<int,string> $dates @phpstan-return list<int> */
    private function newestFirst(array $dates): array
    {
        $only = $this->settings->includes(SitemapItem::KIND_ARTICLE) ? null : array_flip($this->settings->includedIds(SitemapItem::KIND_ARTICLE));

        $rows = [];
        foreach ($dates as $id => $lastmod) {
            if ($only === null || isset($only[$id])) {
                $rows[] = [SitemapDate::normaliseDate($lastmod), \count($rows), (int) $id];
            }
        }
        usort($rows, static fn (array $a, array $b): int => strcmp($b[0], $a[0]) ?: $a[1] <=> $b[1]);

        return array_map(static fn (array $row): int => $row[2], $rows);
    }

    /** @phpstan-return list<SitemapItem> */
    public function items(): array
    {
        return $this->items ??= $this->servedAt($this->source->items());
    }

    public function leftOutFor(string $loc): string
    {
        return $this->excluded()[UrlShape::normalise($loc)] ?? '';
    }

    /** @phpstan-return list<SitemapItem> each address an extension's language versions add, as an item of the entry it extends */
    public function languageVersions(): array
    {
        $listed = [];
        foreach ($this->items() as $item) {
            $listed[UrlShape::normalise($item->loc)] = true;
        }

        $out = [];
        foreach ($this->planResult()->entries as $entry) {
            if (!isset($listed[UrlShape::normalise($entry->loc)])) {
                $out[] = self::itemOf($entry);
            }
        }

        return $out;
    }

    /** @phpstan-return list<SitemapItem> */
    public function languageVersionsOf(string $kind, int $id): array
    {
        $served = $this->servedPlan(withItems: true);
        $this->holders ??= $served->holders();

        $holders = (array) ($this->holders[$kind . '#' . $id] ?? []);
        if ($holders !== []) {
            $served->readVersionsAheadOf($holders[0]);
        }

        $out = [];
        foreach ($holders as $at) {
            foreach ($served->versionsAt($at) as $version) {
                if (!$served->isAnItemsAddress($version->loc)) {
                    $out[] = self::itemOf($version);
                }
            }
        }

        return $out;
    }

    /** @phpstan-return list<SitemapItem> each address the served sitemap lists, its language versions among them */
    public function addresses(): array
    {
        return array_map(static fn (SitemapEntry $entry): SitemapItem => self::itemOf($entry), $this->planResult()->entries);
    }

    /** @phpstan-return \Generator<int,SitemapItem> */
    public function eachAddress(): \Generator
    {
        foreach ($this->servedPlan()->entries() as $entry) {
            yield self::itemOf($entry);
        }
    }

    private static function itemOf(SitemapEntry $entry): SitemapItem
    {
        return new SitemapItem(
            kind:        $entry->kind,
            id:          $entry->id,
            loc:         $entry->loc,
            lastmod:     $entry->lastmod,
            title:       $entry->title,
            images:      $entry->images,
            description: $entry->description,
            language:    $entry->language,
        );
    }

    /** @phpstan-return list<SitemapEntry> */
    public function pageEntries(string $kind, int $id): array
    {
        return $this->docked($this->planner()->build($this->servedAt($this->source->pageItems($kind, $id))))->entries;
    }

    public function withEveryTypeOn(): self
    {
        return new self($this->settings->withEveryTypeOn(), $this->source, $this->indexability, $this->extensions);
    }

    public function isSplit(): bool
    {
        return SitemapSplit::shouldUseIndex($this->servedPlan()->count(), $this->settings->limit());
    }

    private function docked(SitemapPlanResult $plan): SitemapPlanResult
    {
        return $this->servedOrder($plan)->result();
    }

    /** @phpstan-param list<SitemapItem> $items */
    private function servedOrder(SitemapPlanResult $plan, array $items = []): SitemapServedPlan
    {
        $excluded = $this->excluded();
        $versions = array_values($this->extensions->ports(SitemapLanguageVersionsPort::class));
        if ($excluded === []) {
            return SitemapServedPlan::of($plan, $versions, $excluded, $this->indexability, $items);
        }

        $entries = [];
        foreach ($plan->entries as $entry) {
            if (isset($excluded[UrlShape::normalise($entry->loc)])) {
                continue;
            }
            $entries[] = $entry;
        }

        $kept = $plan->withEntries($entries, \count($plan->entries) - \count($entries));

        return SitemapServedPlan::of($kept, $versions, $excluded, $this->indexability, $items);
    }

    /**
     * @phpstan-param list<SitemapItem> $items as the router built them
     * @phpstan-return list<SitemapItem> each at the address an extension says it is served at; with no extension to say it, none that needs one
     */
    private function servedAt(array $items): array
    {
        $port = array_values($this->extensions->ports(SitemapAddressPort::class))[0] ?? null;
        if ($port === null) {
            return array_values(array_filter($items, static fn (SitemapItem $item): bool => !$item->needsServedAddress));
        }

        return array_map(static fn (SitemapItem $item): SitemapItem => $item->withLoc($port->servedAt($item)), $items);
    }

    /** @phpstan-return array<string,string> */
    private function excluded(): array
    {
        if ($this->excluded === null) {
            $this->excluded = [];
            foreach ($this->extensions->ports(SitemapExclusionsPort::class) as $port) {
                foreach ($port->addresses() as $address) {
                    $this->excluded[UrlShape::normalise($address)] ??= $port->reason();
                }
            }
        }

        return $this->excluded;
    }

    /**
     * @phpstan-param list<SitemapEntry> $entries
     * @phpstan-return list<SitemapEntry>
     */
    private function written(array $entries): array
    {
        $ports = array_values($this->extensions->ports(SitemapAlternatesPort::class));
        if ($ports === []) {
            return $entries;
        }

        $out = [];
        foreach ($entries as $entry) {
            foreach ($ports as $port) {
                $entry = $entry->withAlternates($port->alternatesFor($entry));
            }
            $out[] = $entry;
        }

        return $out;
    }

    private function isIndex(): bool
    {
        if ($this->isSplit()) {
            return true;
        }
        foreach ($this->extensions->ports(NewsSitemapPort::class) as $port) {
            if ($port->keepsTheSitemapAnIndex()) {
                return true;
            }
        }

        return false;
    }

    private function partSize(): int
    {
        $count = $this->servedPlan()->count();

        return $this->isSplit() ? SitemapSplit::chunkSize($count, $this->settings->limit()) : max(1, $count);
    }

    private function main(): ?string
    {
        if ($this->isIndex()) {
            return $this->index();
        }

        $entries = $this->planResult()->entries;

        return $entries === [] ? null : SitemapXml::urlset($this->written($entries), $this->settings->advancedSeo());
    }

    private function index(): ?string
    {
        if (!$this->isIndex()) {
            return null;
        }
        $children = $this->children();

        return $children === [] ? null : SitemapXml::index($children);
    }

    private function chunk(int $number): ?string
    {
        $ceiling = (int) ceil(SitemapSplit::HARD_URL_CAP / SitemapSplit::MIN_CONFIGURABLE_LIMIT);
        if ($number < 1 || $number > $ceiling) {
            return null;
        }

        if (!$this->isIndex()) {
            return null;
        }

        $served = $this->servedPlan();
        $size   = $this->partSize();
        $count  = SitemapSplit::chunkCount($served->count(), $size);

        if ($number < 1 || $number > $count) {
            return null;
        }

        $entries = [];
        foreach ($served->entries(($number - 1) * $size, $number * $size) as $entry) {
            $entries[] = $entry;
        }

        return SitemapXml::urlset($this->written($entries), $this->settings->advancedSeo());
    }

    /**
     * @return list<array{loc:string,lastmod:string}>
     */
    private function children(): array
    {
        $served  = $this->servedPlan();
        $size    = $this->partSize();
        $count   = SitemapSplit::chunkCount($served->count(), $size);
        $base    = rtrim($this->source->baseUrl(), '/');
        $newest  = $served->newestLastmods($size);

        $children = [];
        for ($n = 1; $n <= $count; $n++) {
            $children[] = [
                'loc'     => $base . '/' . SitemapRequest::chunkFile($n),
                'lastmod' => $newest[$n - 1] ?? '',
            ];
        }
        foreach ($this->extensions->ports(NewsSitemapPort::class) as $port) {
            $child = $port->indexChild($base, $this->served(...));
            if ($child !== null) {
                $children[] = $child;
            }
        }

        return $children;
    }

    private function answered(string $file): ?string
    {
        $ownerTexts = array_values($this->extensions->ports(OwnerTextLanguagesPort::class));
        foreach (ClaimedAddresses::of($this->extensions->ports(NewsSitemapPort::class), $file) as [$port, $address]) {
            $document = $port->document($address, $this->served(...), $ownerTexts);
            if ($document !== null) {
                return $document;
            }
        }

        return null;
    }

    /**
     * @phpstan-param list<SitemapItem> $items
     * @phpstan-return array{0:list<SitemapItem>,1:list<SitemapEntry>}
     */
    private function served(array $items, bool $applyContentToggles): array
    {
        $items = $this->servedAt($this->source instanceof SitemapTranslationPort ? $this->source->translated($items) : $items);

        return [$items, $this->docked($this->planner($applyContentToggles)->build($items))->entries];
    }
}
