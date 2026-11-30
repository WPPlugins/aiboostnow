<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

#[ExtensionSlot('llms_business_sections', ExtensionSlots::APPEND)]
interface LlmsBusinessSectionsPort
{
    /** @phpstan-return array{0:string,1:list<LlmsEntry>} */
    public function llmsSection(string $siteUrl): array;
}
