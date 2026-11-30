<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class WordPressTask
{
    /** @phpstan-param \Closure(WordPressContainer, TaskRequest):array<string,mixed> $handle */
    private function __construct(
        public readonly bool $writes,
        public readonly \Closure $handle
    ) {
    }

    /** @phpstan-param \Closure(WordPressContainer, TaskRequest):array<string,mixed> $handle */
    public static function writes(\Closure $handle): self
    {
        return new self(true, $handle);
    }

    /** @phpstan-param \Closure(WordPressContainer, TaskRequest):array<string,mixed> $handle */
    public static function reads(\Closure $handle): self
    {
        return new self(false, $handle);
    }
}
