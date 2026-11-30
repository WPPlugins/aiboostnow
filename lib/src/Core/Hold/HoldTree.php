<?php

/**
 * @package     AiBoost\V1\Core\Hold
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Hold;

use AiBoost\V1\Core\Health\HealthRow;

defined('ABSPATH') or die;

interface HoldTree
{
    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param \Closure():bool $open
     * @phpstan-return array<string,mixed>
     */
    public function published(array $settings, \Closure $open): array;

    /**
     * @phpstan-param array<string,mixed> $incoming
     * @phpstan-param array<string,mixed> $current
     * @phpstan-param \Closure():bool $open
     * @phpstan-return list<string>
     */
    public function heldBack(array $incoming, array $current, \Closure $open): array;

    /** @phpstan-param \Closure(string):HoldRowPort $rowOf */
    public function source(\Closure $rowOf): HoldSource;

    /** @phpstan-return list<string> */
    public function healthRowIds(): array;

    /** @phpstan-return list<HealthRow> */
    public function healthRows(?HoldStanding $standing): array;
}
