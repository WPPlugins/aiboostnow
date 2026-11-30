<?php

/**
 * @package     AiBoost\V1\Core\Output
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Output;

use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Settings\MasterSwitch;

defined('ABSPATH') or die;

final class PageBlocksSlot
{
    public function __construct(private readonly ExtensionSlots $slots)
    {
    }

    /** @phpstan-param array<string,mixed> $settings */
    public function appendPageBlocks(HeadBlock $head, BodyBlock $body, array $settings): void
    {
        if (MasterSwitch::isSilent($settings)) {
            return;
        }

        foreach ($this->slots->ports(PageBlocksPort::class) as $port) {
            $port->apply($head, $body);
        }
    }
}
