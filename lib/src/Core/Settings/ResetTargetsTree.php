<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

interface ResetTargetsTree
{
    /** @phpstan-return array<string,ResetScope> reset target => the narrowest scope that clears it */
    public function resetTargets(): array;
}
