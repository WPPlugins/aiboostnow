<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

#[ExtensionSlot('tracking_ids', ExtensionSlots::APPEND)]
interface TrackingIdsPort
{
    /** @phpstan-return list<string> */
    public function ids(): array;

    public function refusedId(): string;

    /** @phpstan-param list<string> $ids */
    public function firstLoadedTwice(string $html, array $ids): ?string;
}
