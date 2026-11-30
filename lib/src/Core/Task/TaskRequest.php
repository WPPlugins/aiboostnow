<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

defined('ABSPATH') or die;

final class TaskRequest
{
    /** @phpstan-param \Closure():\DateTimeImmutable $clock */
    public function __construct(
        public readonly string $task,
        public readonly string $method,
        public readonly TaskFields $fields,
        public readonly TaskFields $posted,
        public readonly AskerPort $asker,
        private readonly \Closure $clock
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return ($this->clock)();
    }
}
