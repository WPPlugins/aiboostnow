<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

#[ExtensionSlot('sitemap_exclusions', ExtensionSlots::APPEND)]
interface SitemapExclusionsPort
{
    /** @phpstan-return list<string> */
    public function addresses(): array;

    public function reason(): string;
}
