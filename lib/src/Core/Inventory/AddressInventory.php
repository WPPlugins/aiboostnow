<?php

/**
 * @package     AiBoost\V1\Core\Inventory
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Inventory;

use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\PageType;
use AiBoost\V1\Core\Page\RobotsChoice;
use AiBoost\V1\Core\Page\SiteRobotsPort;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Sitemap\SitemapDecision;
use AiBoost\V1\Core\Sitemap\SitemapItem;
use AiBoost\V1\Core\Sitemap\SitemapPlan;
use AiBoost\V1\Core\Sitemap\SitemapSettings;

defined('ABSPATH') or die;

final class AddressInventory
{
    private const KIND_TYPE = [
        SitemapItem::KIND_HOMEPAGE => PageType::HOMEPAGE,
        SitemapItem::KIND_ARTICLE  => PageType::ARTICLE,
        SitemapItem::KIND_CATEGORY => PageType::CATEGORY,
        SitemapItem::KIND_TAG      => PageType::TAG,
        SitemapItem::KIND_MENU     => PageType::MENU_OTHER,
    ];

    public function __construct(
        private readonly SitemapSettings $sitemap,
        private readonly IndexabilityPolicy $indexability,
        private readonly SiteRobotsPort $siteRobots
    ) {
    }

    /**
     * @param  list<SitemapItem>     $items  in enumeration order — content before menu
     * @param  array<string,string>  $direct "kind#id" => the stored robots value
     * @param  list<string>          $writableKinds kinds whose answer has somewhere to be stored
     * @return list<AddressRow>
     */
    public function rows(array $items, array $direct = [], array $writableKinds = [], ?Sitemap $served = null): array
    {
        return iterator_to_array($this->eachRow($items, $direct, $writableKinds, $served), false);
    }

    /**
     * @phpstan-param list<SitemapItem>    $items
     * @phpstan-param array<string,string> $direct
     * @phpstan-param list<string>         $writableKinds
     * @phpstan-return \Generator<int,AddressRow>
     */
    public function eachRow(array $items, array $direct = [], array $writableKinds = [], ?Sitemap $served = null): \Generator
    {
        $decisions = (new SitemapPlan($this->sitemap, $this->indexability))->explain($items);
        if ($served !== null) {
            $decisions = self::asServed($decisions, $served);
        }

        $sitemapOff = !$this->sitemap->isEnabled();

        foreach ($decisions as $decision) {
            $item = $decision->item;
            if ($item->loc === '') {
                continue;
            }

            $stored = $direct[$item->kind . '#' . $item->id] ?? '';
            $choice = RobotsChoice::fromStored($stored);

            [$indexed, $indexReason, $indexKey] = $this->indexVerdict($item, $choice);

            yield new AddressRow(
                kind:          $item->kind,
                id:            $item->id,
                url:           $item->loc,
                title:         $item->title,
                inSitemap:     $sitemapOff ? false : $decision->included,
                sitemapReason: $sitemapOff ? SitemapDecision::OUT_SITEMAP_OFF : $decision->reason,
                sitemapKey:    $sitemapOff ? 'enable_sitemap' : $decision->detail,
                indexed:       $indexed,
                indexReason:   $indexReason,
                indexKey:      $indexKey,
                indexChoice:   $choice,
                indexHandSet:  RobotsChoice::isHandSet($stored),
                indexWritable: $item->id > 0 && \in_array($item->kind, $writableKinds, true),
                sitemapChoice:   $decision->choice === '' ? 'default' : $decision->choice,
                sitemapHandSet:  $decision->handSet,
                sitemapWritable: $this->sitemap->carriesChoice($item->kind, $item->id),
                sitemapAuto:     $sitemapOff ? false : $decision->autoIncluded,
                indexAuto:       $this->rulesAloneIndex($item),
            );
        }
    }

    /**
     * @phpstan-param list<SitemapDecision> $decisions
     * @phpstan-return \Generator<int,SitemapDecision>
     */
    private static function asServed(array $decisions, Sitemap $served): \Generator
    {
        $given = [];
        foreach ($decisions as $decision) {
            $leftOut = $decision->included ? $served->leftOutFor($decision->item->loc) : '';
            if ($leftOut !== '') {
                $decision = new SitemapDecision($decision->item, false, $leftOut, '', $decision->choice, $decision->handSet, $decision->autoIncluded);
            }
            yield $decision;

            $identity = $decision->item->kind . '#' . $decision->item->id;
            if (!$decision->included || isset($given[$identity])) {
                continue;
            }
            $versions = $served->languageVersionsOf($decision->item->kind, $decision->item->id);
            if ($versions === []) {
                continue;
            }
            $given[$identity] = true;
            foreach ($versions as $version) {
                yield new SitemapDecision($version, true, $decision->reason, $decision->detail, $decision->choice, $decision->handSet, $decision->autoIncluded);
            }
        }
    }

    /**
     * @phpstan-param list<SitemapItem>    $items
     * @phpstan-param array<string,string> $direct "kind#id" => the stored robots value
     * @phpstan-param list<string>         $changed the rule keys whose value is changing
     * @phpstan-return list<string> "kind#id" of each page set by hand to index that a changed noindex rule reaches
     */
    public function handSetReach(array $items, array $direct, array $changed, IndexabilityPolicy $changedRules): array
    {
        if (array_intersect($changed, $changedRules->ruleKeys()) === []) {
            return [];
        }

        $reached = [];
        foreach ($items as $item) {
            $key = $item->kind . '#' . $item->id;
            if ($item->id <= 0 || isset($reached[$key])) {
                continue;
            }

            if (
                RobotsChoice::indexes(RobotsChoice::fromStored($direct[$key] ?? ''))
                && !$changedRules->rulesIndex((string) parse_url($item->loc, PHP_URL_PATH), $this->typeOf($item))
            ) {
                $reached[$key] = true;
            }
        }

        return array_keys($reached);
    }

    private function rulesAloneIndex(SitemapItem $item): bool
    {
        return $this->indexability->rulesIndex((string) parse_url($item->loc, PHP_URL_PATH), $this->typeOf($item));
    }

    private function typeOf(SitemapItem $item): PageType
    {
        if ($item->searchPage) {
            return PageType::SEARCH;
        }

        return self::KIND_TYPE[$item->opensKind] ?? self::KIND_TYPE[$item->kind] ?? PageType::UNKNOWN;
    }

    /**
     * @param  string $choice the row's direct entry, a {@see RobotsChoice} state
     * @return array{0:bool,1:string,2:string} [indexed, reason, settings key]
     */
    private function indexVerdict(SitemapItem $item, string $choice = RobotsChoice::DEFAULT): array
    {
        if ($choice !== RobotsChoice::DEFAULT) {
            return RobotsChoice::indexes($choice)
                ? [true, AddressRow::INDEX_DEFAULT, '']
                : [false, AddressRow::INDEX_HAND_SET, ''];
        }
        $served = RobotsChoice::fromStored($item->robots);
        if ($served !== RobotsChoice::DEFAULT) {
            return RobotsChoice::indexes($served)
                ? [true, AddressRow::INDEX_DEFAULT, '']
                : [false, $item->robotsFromMenuPage ? SitemapDecision::OUT_NOINDEX_MENU : SitemapDecision::OUT_NOINDEX_OWN, ''];
        }
        if (!RobotsChoice::indexes(RobotsChoice::siteDefault($this->siteRobots->siteRobots()))) {
            return [false, AddressRow::INDEX_SITE_DEFAULT, ''];
        }

        if ($this->indexability->pathIsExcluded((string) parse_url($item->loc, PHP_URL_PATH))) {
            return [false, AddressRow::INDEX_PATH_LIST, $this->indexability->pathRuleKey()];
        }

        $type = $this->typeOf($item);

        if ($this->indexability->forRenderedPage($type)[0]) {
            return [true, AddressRow::INDEX_DEFAULT, ''];
        }

        return [false, AddressRow::INDEX_TYPE_OFF, $this->indexability->settingKeyFor($type)];
    }
}
