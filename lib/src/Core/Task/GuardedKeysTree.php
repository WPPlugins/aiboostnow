<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

defined('ABSPATH') or die;

interface GuardedKeysTree
{
    public function right(): Right;

    /** @phpstan-return list<string> the settings only one who holds right() may change */
    public function guardedKeys(): array;
}
