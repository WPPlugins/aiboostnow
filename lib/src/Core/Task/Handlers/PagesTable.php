<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Box0\AdvancedSeoPort;
use AiBoost\V1\Core\Inventory\AddressInventory;
use AiBoost\V1\Core\Inventory\AddressRow;
use AiBoost\V1\Core\Inventory\PageRobotsPort;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\SiteRobotsPort;
use AiBoost\V1\Core\Page\SiteShapePort;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Settings\SettingsWritePort;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Sitemap\SitemapItem;
use AiBoost\V1\Core\Sitemap\SitemapSettings;
use AiBoost\V1\Core\Task\TaskFields;
use AiBoost\V1\Core\UrlCheck\ScanStorePort;
use AiBoost\V1\Core\UrlCheck\UrlProblems;
use AiBoost\V1\Core\UrlCheck\UrlVerdict;

defined('ABSPATH') or die;

final class PagesTable
{
    public const MAX_LIMIT = 200;

    public const DEFAULT_LIMIT = 50;

    /**
     * @phpstan-param \Closure():bool $holdOpens
     * @phpstan-param \Closure(array<string,mixed>):Sitemap $served the sitemap the site serves, built from what it publishes
     * @phpstan-param \Closure(array<string,mixed>):list<AdvancedSeoPort> $advancedSeo
     * @phpstan-param (\Closure(array<string,mixed>):array<string,mixed>)|null $hostPublished what the host changes in what the site publishes, after the activation lock
     */
    public function __construct(
        public readonly SettingsStore $store,
        public readonly SettingsWritePort $write,
        private readonly \Closure $holdOpens,
        public readonly PageRobotsPort $robots,
        public readonly ScanStorePort $scans,
        private readonly \Closure $served,
        private readonly \Closure $advancedSeo,
        public readonly SiteRobotsPort $siteRobots,
        public readonly SiteShapePort $shape,
        private readonly ?\Closure $hostPublished = null
    ) {
    }

    /**
     * @phpstan-param array<string,mixed> $settings as stored
     * @phpstan-return array<string,mixed> what the site publishes
     */
    public function published(array $settings): array
    {
        $published = Hold::published($settings, $this->holdOpens);

        return $this->hostPublished === null ? $published : ($this->hostPublished)($published);
    }

    /** @phpstan-param array<string,mixed> $published */
    public function served(array $published): Sitemap
    {
        return ($this->served)($published);
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return list<AdvancedSeoPort>
     */
    public function advancedSeo(array $settings): array
    {
        return ($this->advancedSeo)($settings);
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<AdvancedSeoPort> $seo
     */
    public function policy(array $settings, array $seo): IndexabilityPolicy
    {
        return IndexabilityPolicy::fromSettings($settings, $seo)->withSiteShape(
            $this->shape->basePath(),
            $this->shape->sefLanguagePrefixes(),
            $this->shape->sefServedBare()
        );
    }

    /** @phpstan-param array<string,mixed> $published */
    public function inventory(array $published): AddressInventory
    {
        $seo = $this->advancedSeo($published);

        return new AddressInventory(new SitemapSettings($published, $seo), $this->policy($published, $seo), $this->siteRobots);
    }

    /** @phpstan-param array<string,mixed> $settings as stored */
    public function isEnumerated(array $settings, string $kind, int $id): bool
    {
        foreach ($this->served($this->published($settings))->items() as $item) {
            if ($item->kind === $kind && $item->id === $id) {
                return true;
            }
        }

        return false;
    }

    /**
     * @phpstan-param array<string,mixed> $settings as stored
     * @phpstan-return array<string,mixed>|null
     */
    public function rowAfterWrite(array $settings, string $kind, int $id): ?array
    {
        $settings  = $this->published($settings);
        $inventory = $this->inventory($settings);
        $direct    = $this->robots->read([$kind => [$id]]);
        $measured  = $this->scans->latestByUrl();

        $served = $this->served($settings);
        foreach ($inventory->eachRow($served->items(), $direct, $this->robots::writableKinds(), $served) as $row) {
            if ($row->kind === $kind && $row->id === $id) {
                return self::withMeasured($row, $measured);
            }
        }

        return null;
    }

    /**
     * @phpstan-return list<string>|null "kind#id" of each page set by hand to index that the changed noindex rules reach; null when the settings cannot be read
     */
    public function reachOfTheChange(TaskFields $fields): ?array
    {
        $read = $this->store->read();
        if ($read->isUnreadable()) {
            return null;
        }

        $proposed = json_decode((string) $fields->raw('changed', '{}'), true);
        $proposed = \is_array($proposed) ? $proposed : [];

        $settings = $read->settings();
        $changed  = [];
        $seo      = $this->advancedSeo($settings);
        foreach ($proposed as $key => $value) {
            if (\in_array($key, IndexabilityPolicy::ruleKeysWith($seo), true)) {
                $settings[$key] = self::settingText($value);
                $changed[]      = (string) $key;
            }
        }
        if ($changed === []) {
            return [];
        }
        $settings = $this->published($settings);

        $inventory = new AddressInventory(
            new SitemapSettings($settings, $seo),
            IndexabilityPolicy::fromSettings($settings, $seo),
            $this->siteRobots
        );
        $items = $this->served($settings)->items();

        return $inventory->handSetReach(
            $items,
            $this->robots->read(self::idsByKind($items)),
            $changed,
            IndexabilityPolicy::fromSettingsOnly($settings, $changed, $seo)->withSiteShape(
                $this->shape->basePath(),
                $this->shape->sefLanguagePrefixes(),
                $this->shape->sefServedBare()
            )
        );
    }

    /**
     * @phpstan-param list<SitemapItem> $items
     * @phpstan-return array<string,list<int>>
     */
    public static function idsByKind(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if ($item->id > 0) {
                $out[$item->kind][] = $item->id;
            }
        }

        return $out;
    }

    /**
     * @phpstan-param array<string,array<string,mixed>> $measured address → stored verdict
     * @phpstan-return array<string,mixed>
     */
    public static function withMeasured(AddressRow $row, array $measured): array
    {
        $out = $row->toArray();
        $hit = $measured[$row->url] ?? null;

        if (!\is_array($hit)) {
            $out['measured'] = ['scanned' => false];

            return $out;
        }

        $verdict = UrlVerdict::fromArray($hit);

        $out['measured'] = [
            'scanned'   => true,
            'http'      => $verdict->http,
            'category'  => $verdict->category,
            'problems'  => UrlProblems::of($verdict),
            'checkedAt' => (string) ($hit['checkedAt'] ?? ''),
        ];

        return $out;
    }

    private static function settingText(mixed $value): string
    {
        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }

        return \is_scalar($value) ? (string) $value : '';
    }
}
