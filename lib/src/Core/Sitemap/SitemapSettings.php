<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Box0\AdvancedSeoAnswers;
use AiBoost\V1\Core\Page\IndexabilityPolicy;

defined('ABSPATH') or die;

final class SitemapSettings
{
    private const KIND_TOGGLE = [
        SitemapItem::KIND_ARTICLE  => 'sitemap_articles',
        SitemapItem::KIND_CATEGORY => 'sitemap_categories',
        SitemapItem::KIND_MENU     => 'sitemap_menu_items',
        SitemapItem::KIND_TAG      => 'sitemap_tags',
    ];

    private const KIND_EXCLUSION = [
        SitemapItem::KIND_ARTICLE  => 'sitemap_exclude_articles',
        SitemapItem::KIND_CATEGORY => 'sitemap_exclude_categories',
        SitemapItem::KIND_MENU     => 'sitemap_exclude_menu_items',
    ];

    private const KIND_INCLUSION = [
        SitemapItem::KIND_ARTICLE  => 'sitemap_include_articles',
        SitemapItem::KIND_CATEGORY => 'sitemap_include_categories',
        SitemapItem::KIND_MENU     => 'sitemap_include_menu_items',
    ];

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<\AiBoost\V1\Core\Box0\AdvancedSeoPort> $advancedSeo
     */
    public function __construct(private readonly array $settings, private readonly array $advancedSeo = [])
    {
    }

    public function isEnabled(): bool
    {
        return $this->raw('enable_sitemap') === '1';
    }

    public function withEveryTypeOn(): self
    {
        return new self(array_merge($this->settings, array_fill_keys(self::KIND_TOGGLE, '1')), $this->advancedSeo);
    }

    public function includes(string $kind): bool
    {
        if ($kind === SitemapItem::KIND_HOMEPAGE) {
            return true;
        }

        $key = self::KIND_TOGGLE[$kind] ?? '';

        return $key !== '' && $this->raw($key) === '1';
    }

    public function toggleKeyFor(string $kind): string
    {
        return self::KIND_TOGGLE[$kind] ?? '';
    }

    public function exclusionKeyFor(string $kind): string
    {
        return self::KIND_EXCLUSION[$kind] ?? '';
    }

    public function inclusionKeyFor(string $kind): string
    {
        return self::KIND_INCLUSION[$kind] ?? '';
    }

    public function carriesChoice(string $kind, int $id): bool
    {
        return $id > 0
            && isset(self::KIND_EXCLUSION[$kind])
            && isset(self::KIND_INCLUSION[$kind]);
    }

    /** @return array{0:list<int>,1:list<int>} [excluded, included] after this row's SitemapChoice */
    public function listsAfterChoice(string $kind, int $id, string $choice): array
    {
        if (!$this->carriesChoice($kind, $id)) {
            return [[], []];
        }

        $without = static fn (array $ids): array => array_values(array_filter(
            $ids,
            static fn (int $one): bool => $one !== $id
        ));

        $excluded = $without($this->excludedIds($kind));
        $included = $without($this->includedIds($kind));

        if ($choice === SitemapChoice::OUT) {
            $excluded[] = $id;
        } elseif ($choice === SitemapChoice::IN) {
            $included[] = $id;
        }

        return [$excluded, $included];
    }

    /** @phpstan-return array{0:string,1:string}|null */
    public function advancedSeoReason(string $url, ?IndexabilityPolicy $paths): ?array
    {
        return (new AdvancedSeoAnswers($this->advancedSeo, $this->settings))->sitemapReason($url, $paths);
    }

    /** @phpstan-param list<SitemapDecision> $decisions */
    public function advancedSeoDrops(array $decisions): int
    {
        return (new AdvancedSeoAnswers($this->advancedSeo, $this->settings))->sitemapDrops($decisions);
    }

    /**
     * @phpstan-param list<SitemapImage> $images
     * @phpstan-return list<SitemapImage>
     */
    public function imagesKept(array $images): array
    {
        return (new AdvancedSeoAnswers($this->advancedSeo, $this->settings))->sitemapImages($images);
    }

    /** @phpstan-return list<\AiBoost\V1\Core\Box0\AdvancedSeoPort> */
    public function advancedSeo(): array
    {
        return $this->advancedSeo;
    }

    /** @see SitemapSplit for why 0 is not the same as "never split" */
    public function limit(): int
    {
        return SitemapSplit::offeredLimit((int) $this->raw('sitemap_limit'));
    }

    /**
     * @return list<int>
     */
    public function excludedIds(string $kind): array
    {
        $key = self::KIND_EXCLUSION[$kind] ?? '';
        if ($key === '') {
            return [];
        }

        return self::parseIdList($this->raw($key));
    }

    /**
     * @return array<string,list<int>> kind => excluded ids, for every kind that has a list
     */
    public function allExclusions(): array
    {
        $out = [];
        foreach (array_keys(self::KIND_EXCLUSION) as $kind) {
            $ids = $this->excludedIds($kind);
            if ($ids !== []) {
                $out[$kind] = $ids;
            }
        }

        return $out;
    }

    /**
     * @return list<int>
     */
    public function includedIds(string $kind): array
    {
        $key = self::KIND_INCLUSION[$kind] ?? '';
        if ($key === '') {
            return [];
        }

        return self::parseIdList($this->raw($key));
    }

    /**
     * @return array<string,list<int>> kind => forced-in ids, for every kind that has a list
     */
    public function allInclusions(): array
    {
        $out = [];
        foreach (array_keys(self::KIND_INCLUSION) as $kind) {
            $ids = $this->includedIds($kind);
            if ($ids !== []) {
                $out[$kind] = $ids;
            }
        }

        return $out;
    }

    /**
     * @return list<int>
     */
    public static function parseIdList(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        $values = null;
        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            $values  = \is_array($decoded) ? $decoded : null;
        }
        if ($values === null) {
            $values = explode(',', $raw);
        }

        $ids = [];
        foreach ($values as $value) {
            if (\is_array($value)) {
                $value = $value['id'] ?? null;
            }
            if (!is_scalar($value)) {
                continue;
            }
            $id = (int) trim((string) $value);
            if ($id > 0 && !\in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function raw(string $key): string
    {
        $value = $this->settings[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
