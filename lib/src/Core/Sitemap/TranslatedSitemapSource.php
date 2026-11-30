<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Text\TranslationOverlayPort;
use AiBoost\V1\Core\Text\TranslationReadAheadPort;

defined('ABSPATH') or die;

final class TranslatedSitemapSource implements SitemapSourcePort, SitemapArticlesOnDemandPort, SitemapTranslationPort
{
    public const FIELDS = ['title', 'meta_description'];

    public function __construct(
        private readonly SitemapSourcePort $source,
        private readonly TranslationOverlayPort $overlay
    ) {
    }

    public function baseUrl(): string
    {
        return $this->source->baseUrl();
    }

    public function items(): array
    {
        return $this->translated($this->source->items());
    }

    public function articleDates(): ?array
    {
        return $this->source instanceof SitemapArticlesOnDemandPort ? $this->source->articleDates() : null;
    }

    public function articleItemCount(): int
    {
        return $this->source instanceof SitemapArticlesOnDemandPort ? $this->source->articleItemCount() : 0;
    }

    public function allLanguagesArticleItemCount(): int
    {
        return $this->source instanceof SitemapArticlesOnDemandPort ? $this->source->allLanguagesArticleItemCount() : 0;
    }

    public function itemsWithArticles(array $articleIds): array
    {
        return $this->translated($this->source instanceof SitemapArticlesOnDemandPort ? $this->source->itemsWithArticles($articleIds) : $this->source->items());
    }

    public function articlesAt(array $locs): array
    {
        return $this->source instanceof SitemapArticlesOnDemandPort ? $this->source->articlesAt($locs) : [];
    }

    public function pageItems(string $kind, int $id): array
    {
        return $this->translated($this->source->pageItems($kind, $id));
    }

    public function siteLanguage(): string
    {
        return $this->source->siteLanguage();
    }

    /**
     * @phpstan-param list<SitemapItem> $items
     * @phpstan-return list<SitemapItem>
     */
    public function translated(array $items): array
    {
        $site = null;

        if ($this->overlay instanceof TranslationReadAheadPort) {
            $rows      = [];
            $languages = [];
            foreach ($items as $item) {
                if ($item->id > 0) {
                    $rows[$item->kind][$item->id] = $item->language;
                    $served                       = $item->servedLanguage();
                    $languages[$served === '' || $served === '*' ? ($site ??= $this->siteLanguage()) : $served] = true;
                }
            }
            if ($rows !== []) {
                $this->overlay->readAhead($rows, array_keys($languages), self::FIELDS);
            }
        }

        $out = [];
        foreach ($items as $item) {
            if ($item->id <= 0) {
                $out[] = $item;
                continue;
            }

            $language = $item->servedLanguage();
            if ($language === '' || $language === '*') {
                $language = $site ??= $this->siteLanguage();
            }

            $title       = $this->overlay->overlay($item->kind, $item->id, 'title', $language);
            $description = $this->overlay->overlay($item->kind, $item->id, 'meta_description', $language);

            $out[] = $title === null && $description === null ? $item : $this->rewritten($item, $title, $description);
        }

        return $out;
    }

    private function rewritten(SitemapItem $item, ?string $title, ?string $description): SitemapItem
    {
        $images = $item->images;
        if ($title !== null) {
            $images = [];
            foreach ($item->images as $image) {
                $images[] = $image->title === trim($item->title) ? (SitemapImage::of($image->loc, $title) ?? $image) : $image;
            }
        }

        return new SitemapItem(
            kind:         $item->kind,
            id:           $item->id,
            loc:          $item->loc,
            lastmod:      $item->lastmod,
            title:        $title ?? $item->title,
            images:       $images,
            opensKind:    $item->opensKind,
            opensId:      $item->opensId,
            published:    $item->published,
            language:     $item->language,
            neverPublic:  $item->neverPublic,
            searchPage:   $item->searchPage,
            containerIds: $item->containerIds,
            description:  $description ?? $item->description,
            servedIn:     $item->servedIn,
            needsServedAddress: $item->needsServedAddress,
            robots:       $item->robots,
        );
    }
}
