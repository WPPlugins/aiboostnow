<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapImage
{
    private function __construct(
        public readonly string $loc,
        public readonly string $title
    ) {
    }

    public static function of(string $loc, string $title = ''): ?self
    {
        $loc = trim($loc);
        if ($loc === '' || str_contains($loc, '#')) {
            return null;
        }
        if (!str_starts_with($loc, 'http://') && !str_starts_with($loc, 'https://')) {
            return null;
        }

        return new self($loc, trim($title));
    }
}
