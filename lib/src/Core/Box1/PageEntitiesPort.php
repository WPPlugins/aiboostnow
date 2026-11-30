<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Page\PageContext;

defined('ABSPATH') or die;

#[ExtensionSlot('page_entities', ExtensionSlots::APPEND)]
interface PageEntitiesPort
{
    /** @phpstan-return list<SchemaNode> */
    public function entitiesOf(PageContext $page, string $pageUrl, NodeIds $ids, ?SchemaNode $business): array;
}
