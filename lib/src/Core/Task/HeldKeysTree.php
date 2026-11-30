<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

defined('ABSPATH') or die;

interface HeldKeysTree
{
    /** @phpstan-return list<string> the settings no save may change now, since another extension publishes what they hold; none while nothing does */
    public function heldKeys(): array;
}
