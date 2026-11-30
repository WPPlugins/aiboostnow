<?php

/**
 * @package     AiBoost\V1\Core\Box4
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box4;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

#[ExtensionSlot('tag_consent', ExtensionSlots::FILL)]
interface TagConsentPort
{
    /** @phpstan-return array<string,string> */
    public function holdingAttributes(string $tag): array;
}
