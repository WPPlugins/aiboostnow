<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

#[ExtensionSlot('content_row', ExtensionSlots::FILL)]
interface TranslationOverlayPort
{
    /**
     * @param string $kind     CMS-neutral entity kind — `article`, `category`, `tag`, `contact`
     * @param int    $id       that row's id
     * @param string $field    the field being resolved, in OUR vocabulary:
     * @param string $language the IETF tag being served — in v1 always the site's
     */
    public function overlay(string $kind, int $id, string $field, string $language): ?string;
}
