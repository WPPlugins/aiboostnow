<?php

/**
 * @package     AiBoost\V1\Core\Hold
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Hold;

defined('ABSPATH') or die;

interface HoldSource
{
    public function opens(): bool;

    public function standing(string $now): HoldStanding;

    /** @phpstan-return array<string,mixed> */
    public function bootFields(string $now): array;
}
