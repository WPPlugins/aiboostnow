<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Sitemap\SitemapAlternate;

defined('ABSPATH') or die;

#[ExtensionSlot('head_alternates', ExtensionSlots::APPEND)]
interface HeadAlternatesPort
{
    public const OURS = 'ours';

    public const THEIRS = 'theirs';

    /** @phpstan-return self::OURS|self::THEIRS|string anything but THEIRS reads as OURS */
    public function whenAnotherSetIsOn(): string;

    /** @phpstan-return list<SitemapAlternate> */
    public function alternatesForPage(PageContext $page): array;
}
