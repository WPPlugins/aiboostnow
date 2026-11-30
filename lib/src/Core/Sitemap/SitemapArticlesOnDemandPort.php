<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

interface SitemapArticlesOnDemandPort
{
    /** @phpstan-return array<int,string>|null */
    public function articleDates(): ?array;

    public function articleItemCount(): int;

    public function allLanguagesArticleItemCount(): int;

    /** @phpstan-param list<int> $articleIds @phpstan-return list<SitemapItem> */
    public function itemsWithArticles(array $articleIds): array;

    /** @phpstan-param list<string> $locs @phpstan-return list<int> the listed articles served at these addresses */
    public function articlesAt(array $locs): array;
}
