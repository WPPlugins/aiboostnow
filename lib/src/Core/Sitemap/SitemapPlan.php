<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\PageType;
use AiBoost\V1\Core\Page\RobotsChoice;

defined('ABSPATH') or die;

final class SitemapPlan
{
    public function __construct(
        private readonly SitemapSettings $settings,
        private readonly ?IndexabilityPolicy $indexability = null,
        private readonly bool $applyContentToggles = true
    ) {
    }

    /**
     * @param  list<SitemapItem> $items in enumeration order — content before menu
     */
    public function build(array $items): SitemapPlanResult
    {
        $entries    = [];
        $droppedOff = 0;
        $droppedEx  = 0;
        $droppedShape = 0;
        $droppedDupe  = 0;
        $droppedSystem = 0;
        $droppedCap    = 0;
        /** @var list<string> */
        $unusable = [];

        $decisions = $this->explain($items);
        foreach ($decisions as $decision) {
            if ($decision->included) {
                $item = $decision->item;
                $entries[] = new SitemapEntry(
                    loc:        $item->loc,
                    lastmod:    SitemapDate::normaliseDate($item->lastmod),
                    kind:       $item->kind,
                    id:         $item->id,
                    images:     $this->settings->imagesKept($item->images),
                    title:      $item->title,
                    identityKind: $item->contentIdentity()[0],
                    description: $item->description,
                    language:   $item->language,
                    identityId: $item->contentIdentity()[1],
                );
                continue;
            }

            switch ($decision->reason) {
                case SitemapDecision::OUT_TYPE_OFF:
                    $droppedOff++;
                    break;
                case SitemapDecision::OUT_SYSTEM:
                case SitemapDecision::OUT_NOINDEX_TYPE:
                case SitemapDecision::OUT_NOINDEX_OWN:
                case SitemapDecision::OUT_NOINDEX_MENU:
                    $droppedSystem++;
                    break;
                case SitemapDecision::OUT_EXCLUDED:
                case SitemapDecision::OUT_CONTAINER_EXCLUDED:
                    $droppedEx++;
                    break;
                case SitemapDecision::OUT_UNUSABLE:
                    $droppedShape++;
                    if (\count($unusable) < 20) {
                        $unusable[] = $decision->item->loc;
                    }
                    break;
                case SitemapDecision::OUT_DUPLICATE:
                    $droppedDupe++;
                    break;
                case SitemapDecision::OUT_CAP:
                    $droppedCap++;
                    break;
            }
        }

        return new SitemapPlanResult(
            entries:        $entries,
            seen:           \count($items),
            droppedOff:     $droppedOff,
            droppedExcluded: $droppedEx,
            droppedShape:   $droppedShape,
            droppedDuplicate: $droppedDupe,
            droppedSystem:  $droppedSystem + $this->settings->advancedSeoDrops($decisions),
            droppedCap:     $droppedCap,
            unusableSamples: $unusable,
        );
    }

    /**
     * @param  list<SitemapItem> $items in enumeration order — content before menu
     * @return list<SitemapDecision>
     */
    public function explain(array $items): array
    {
        $exclusions = $this->settings->allExclusions();
        $inclusions = $this->settings->allInclusions();

        $decisions = [];
        $seen      = [];
        $kept      = 0;

        foreach ($items as $item) {
            if (!$item instanceof SitemapItem) {
                continue;
            }

            $decision    = $this->decide($item, $exclusions, $inclusions, $seen, $kept);
            $decisions[] = $decision;

            if ($decision->included) {
                $kept++;
            }
        }

        return $decisions;
    }

    /**
     * @param array<string,list<int>> $exclusions
     * @param array<string,list<int>> $inclusions
     * @param array<string,bool>      $seen mutated: the addresses and pages already taken
     * @param int                     $kept how many entries are already in — the cap reads it
     */
    private function decide(SitemapItem $item, array $exclusions, array $inclusions, array &$seen, int $kept): SitemapDecision
    {
        [$identityKind, $identityId] = $item->contentIdentity();
        $identityDiffers = $identityKind !== $item->kind || $identityId !== $item->id;

        $ownOut = \in_array($item->id, $exclusions[$item->kind] ?? [], true);
        $ownIn  = !$ownOut && \in_array($item->id, $inclusions[$item->kind] ?? [], true);
        $choice = $ownOut ? SitemapChoice::OUT : ($ownIn ? SitemapChoice::IN : '');

        $identityOut = $identityDiffers && \in_array($identityId, $exclusions[$identityKind] ?? [], true);
        $identityIn  = $identityDiffers && !$identityOut
            && \in_array($identityId, $inclusions[$identityKind] ?? [], true);

        $forcedIn = $this->applyContentToggles
            && ($ownIn || $identityIn) && !$ownOut && !$identityOut;

        $sefKnown  = null;
        $sefShaped = function () use (&$sefKnown, $item): bool {
            return $sefKnown ??= UrlShape::isSefShaped($item->loc);
        };

        $auto = $choice !== ''
            && $this->autoIncluded($item, $exclusions, $identityOut, $identityIn, $sefShaped());

        $isHome = $item->kind === SitemapItem::KIND_HOMEPAGE;

        if ($this->applyContentToggles && !$forcedIn && !$isHome && !$this->includesItem($item)) {
            return new SitemapDecision(
                $item,
                false,
                SitemapDecision::OUT_TYPE_OFF,
                $this->typeOffKey($item),
                $choice,
                $choice !== '',
                $auto
            );
        }

        $system = $this->systemReason($item);
        if ($system !== null) {
            return new SitemapDecision($item, false, $system[0], $system[1], $choice, $choice !== '', $auto);
        }

        $excluded = $isHome ? null : $this->exclusionReason($item, $exclusions);
        if (
            $excluded !== null
            && !($forcedIn && $excluded[0] === SitemapDecision::OUT_CONTAINER_EXCLUDED)
        ) {
            return new SitemapDecision($item, false, $excluded[0], $excluded[1], $choice, $choice !== '', $auto);
        }

        if (!$sefShaped()) {
            return new SitemapDecision($item, false, SitemapDecision::OUT_UNUSABLE, '', $choice, $choice !== '', $auto);
        }

        $identityKey = $identityId > 0 ? $identityKind . '#' . $identityId : '';

        $key        = UrlShape::normalise($item->loc);
        $claimedKey = $identityKey === '' ? '' : 'claimed ' . $identityKey;
        $copyKey    = $identityKey === '' || $item->servedIn === '' ? '' : $identityKey . '@' . $item->servedIn;
        $duplicate  = $copyKey !== ''
            ? isset($seen[$copyKey]) || isset($seen[$claimedKey])
            : $identityKey !== '' && !$isHome && isset($seen[$identityKey]);
        if (isset($seen[$key]) || $duplicate) {
            return new SitemapDecision($item, false, SitemapDecision::OUT_DUPLICATE, '', $choice, $choice !== '', $auto);
        }
        $seen[$key] = true;
        if ($identityKey !== '') {
            $seen[$identityKey] = true;
        }
        if ($copyKey !== '') {
            $seen[$copyKey] = true;
        } elseif ($claimedKey !== '') {
            $seen[$claimedKey] = true;
        }

        if ($kept >= SitemapSplit::HARD_URL_CAP) {
            return new SitemapDecision($item, false, SitemapDecision::OUT_CAP, '', $choice, $choice !== '', $auto);
        }

        if ($isHome) {
            return new SitemapDecision($item, true, SitemapDecision::IN_HOMEPAGE, '', $choice, $choice !== '', $auto);
        }

        if ($forcedIn) {
            return new SitemapDecision(
                $item,
                true,
                SitemapDecision::IN_INCLUDED,
                $this->settings->inclusionKeyFor($ownIn ? $item->kind : $identityKind),
                $choice,
                $choice !== '',
                $auto
            );
        }

        return new SitemapDecision(
            $item,
            true,
            SitemapDecision::IN_TYPE_ON,
            $this->applyContentToggles ? $this->settings->toggleKeyFor($item->kind) : '',
            $choice,
            $choice !== '',
            $auto
        );
    }

    /**
     * @param array<string,list<int>> $exclusions
     * @param bool $sefShaped the one shape test's answer, computed by the caller
     */
    private function autoIncluded(SitemapItem $item, array $exclusions, bool $identityOut, bool $identityIn, bool $sefShaped): bool
    {
        if ($identityOut) {
            return false;
        }
        if ($this->applyContentToggles && !$identityIn && !$this->includesItem($item)) {
            return false;
        }
        if ($this->systemReason($item) !== null) {
            return false;
        }
        if (!$identityIn) {
            $excludedCategories = $exclusions[SitemapItem::KIND_CATEGORY] ?? [];
            foreach ($item->containerIds as $containerId) {
                if ($item->kind === SitemapItem::KIND_CATEGORY && $containerId === $item->id) {
                    continue;
                }
                if (\in_array($containerId, $excludedCategories, true)) {
                    return false;
                }
            }
        }

        return $sefShaped;
    }

    private function typeOffKey(SitemapItem $item): string
    {
        if (!$this->settings->includes($item->kind)) {
            return $this->settings->toggleKeyFor($item->kind);
        }

        [$identityKind] = $item->contentIdentity();

        return $this->settings->toggleKeyFor($identityKind);
    }

    private function includesItem(SitemapItem $item): bool
    {
        if (!$this->settings->includes($item->kind)) {
            return false;
        }

        [$identityKind] = $item->contentIdentity();

        return $identityKind === $item->kind || $this->settings->includes($identityKind);
    }

    /**
     * @param  array<string,list<int>> $exclusions
     * @return array{0:string,1:string}|null [reason, settings key] — null when nothing excludes it
     */
    private function exclusionReason(SitemapItem $item, array $exclusions): ?array
    {
        [$identityKind, $identityId] = $item->contentIdentity();

        if (\in_array($identityId, $exclusions[$identityKind] ?? [], true)) {
            return [SitemapDecision::OUT_EXCLUDED, $this->settings->exclusionKeyFor($identityKind)];
        }

        if (
            ($item->kind !== $identityKind || $item->id !== $identityId)
            && \in_array($item->id, $exclusions[$item->kind] ?? [], true)
        ) {
            return [SitemapDecision::OUT_EXCLUDED, $this->settings->exclusionKeyFor($item->kind)];
        }

        $excludedCategories = $exclusions[SitemapItem::KIND_CATEGORY] ?? [];
        if ($excludedCategories === []) {
            return null;
        }

        foreach ($item->containerIds as $containerId) {
            if (\in_array($containerId, $excludedCategories, true)) {
                return [SitemapDecision::OUT_CONTAINER_EXCLUDED, $this->settings->exclusionKeyFor(SitemapItem::KIND_CATEGORY)];
            }
        }

        return null;
    }

    /**
     * @return array{0:string,1:string}|null [reason, settings key] — null when it is not a system page
     */
    private function systemReason(SitemapItem $item): ?array
    {
        if ($item->neverPublic) {
            return [SitemapDecision::OUT_SYSTEM, ''];
        }

        $own = RobotsChoice::fromStored($item->robots);
        if ($own !== RobotsChoice::DEFAULT && !RobotsChoice::indexes($own)) {
            return [$item->robotsFromMenuPage ? SitemapDecision::OUT_NOINDEX_MENU : SitemapDecision::OUT_NOINDEX_OWN, ''];
        }

        $askPaths = $this->indexability !== null && !RobotsChoice::indexes($own);
        $advanced = $this->settings->advancedSeoReason($item->loc, $askPaths ? $this->indexability : null);
        if ($advanced !== null) {
            return $advanced;
        }

        if ($this->indexability === null || !$askPaths) {
            return null;
        }

        if (
            $item->kind === SitemapItem::KIND_TAG
            || $item->opensKind === SitemapItem::KIND_TAG
        ) {
            return $this->indexability->forRenderedPage(PageType::TAG)[0]
                ? null
                : [SitemapDecision::OUT_NOINDEX_TYPE, 'noindex_tag'];
        }

        return null;
    }
}
