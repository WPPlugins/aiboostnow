<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

interface ErrorLogReadPort
{
    public function unusableReason(): string;

    /** @phpstan-return array{rows: array<int,array<string,mixed>>, total: int, sources: string[], failed: bool} */
    public function read(LogQuery $query): array;

    /** @phpstan-return array{total:int, errors24h:int, lastAt:string} */
    public function summary(): array;

    public function clear(): bool;
}
