<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Cms\BreadcrumbStep;
use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Page\PageContext;

defined('ABSPATH') or die;

#[ExtensionSlot('page_trail', ExtensionSlots::FILL)]
interface PageTrailPort
{
    /** @phpstan-return list<BreadcrumbStep> none for a page this port does not know */
    public function trailOf(PageContext $page): array;
}
