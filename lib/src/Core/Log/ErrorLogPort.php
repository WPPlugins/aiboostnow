<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

interface ErrorLogPort
{
    /** @phpstan-return array{severity:string, at:int}|null */
    public function newestOf(string $source): ?array;

    public function write(LogEntry $entry): bool;
}
