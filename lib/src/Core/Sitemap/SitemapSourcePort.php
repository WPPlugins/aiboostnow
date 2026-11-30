<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

interface SitemapSourcePort
{
    public function baseUrl(): string;

    /**
     * @return list<SitemapItem>
     */
    public function items(): array;

    /** @phpstan-return list<SitemapItem> */
    public function pageItems(string $kind, int $id): array;

    public function siteLanguage(): string;
}
