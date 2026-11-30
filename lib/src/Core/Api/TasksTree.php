<?php

/**
 * @package     AiBoost\V1\Core\Api
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Api;

defined('ABSPATH') or die;

interface TasksTree
{
    /** @phpstan-return list<string> the admin tasks of this tree that only read */
    public function readTasks(): array;

    /** @phpstan-return list<string> the admin tasks of this tree that may write */
    public function writeTasks(): array;
}
