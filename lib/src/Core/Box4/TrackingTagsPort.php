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
use AiBoost\V1\Core\Output\BodyBlock;
use AiBoost\V1\Core\Output\HeadBlock;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

#[ExtensionSlot('tracking_tags', ExtensionSlots::APPEND)]
interface TrackingTagsPort
{
    /** @phpstan-return list<string> */
    public function tags(HeadBlock $head, BodyBlock $body, TextProviderPort $text, string $currentUrl, ?TagConsentPort $consent, bool $hideComments): array;
}
