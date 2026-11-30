<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

defined('ABSPATH') or die;

final class LlmsContent
{
    /**
     * @param list<LlmsEntry> $all    every page the sitemap publishes
     * @param list<LlmsEntry> $pages  the site's own sections — its menu pages
     * @param list<LlmsEntry> $recent the newest articles, newest first
     */
    public function __construct(
        public readonly string $siteName,
        public readonly string $baseUrl,
        public readonly array $all = [],
        public readonly array $pages = [],
        public readonly array $recent = []
    ) {
    }
}
