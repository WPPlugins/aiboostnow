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

#[ExtensionSlot('owner_text_languages', ExtensionSlots::FILL)]
interface OwnerTextLanguagesPort
{
    /** @phpstan-param string $language the IETF tag a file names for one of its entries, never the request's */
    public function inLanguage(string $language): OwnerTextPort;
}
