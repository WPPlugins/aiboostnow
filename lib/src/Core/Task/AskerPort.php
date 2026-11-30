<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

defined('ABSPATH') or die;

interface AskerPort
{
    public function id(): int;

    public function name(): string;

    public function may(Right $right): bool;

    public function mayEdit(string $kind, int $id): bool;
}
