<?php

/**
 * @package     AiBoost\V1\Core\Box2
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box2;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Page\PageContext;

defined('ABSPATH') or die;

#[ExtensionSlot('share_card', ExtensionSlots::FILL)]
interface ShareCardPort
{
    public const TITLE = 'og_title';

    public const DESCRIPTION = 'og_description';

    public function valueFor(string $field, PageContext $page): string;
}
