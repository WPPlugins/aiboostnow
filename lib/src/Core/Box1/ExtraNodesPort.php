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
use AiBoost\V1\Core\Text\TranslationOverlayPort;

defined('ABSPATH') or die;

#[ExtensionSlot('extra_nodes', ExtensionSlots::APPEND)]
interface ExtraNodesPort
{
    /** @phpstan-return list<SchemaNode> */
    public function articleNodes(
        TranslationOverlayPort $translations,
        PageContext $page,
        string $pageUrl,
        NodeIds $ids,
        BusinessEntityNode $business,
        bool $articleInGraph
    ): array;

    /** @phpstan-return list<SourcedNode> */
    public function pageNodes(
        PageContext $page,
        PageWords $words,
        string $pageUrl,
        ?NodeIds $ids,
        string $document
    ): array;
}
