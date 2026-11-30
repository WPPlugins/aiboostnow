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

#[ExtensionSlot('owner_text', ExtensionSlots::FILL)]
interface OwnerTextPort
{
    /**
     * @param string $settingKey a manifest-declared field key
     * @return OwnerValue|null NULL when the field is empty for this request
     */
    public function forField(string $settingKey): ?OwnerValue;
}
