<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapAlternate
{
    private function __construct(
        public readonly string $hreflang,
        public readonly string $href
    ) {
    }

    public static function of(string $hreflang, string $href): ?self
    {
        $hreflang = trim($hreflang);
        $href     = trim($href);

        if ($hreflang === '' || !UrlShape::isSefShaped($href)) {
            return null;
        }

        return new self($hreflang, $href);
    }
}
