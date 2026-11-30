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

interface HoldStanding
{
    /** @phpstan-return list<HealthRow> */
    public function healthRows(): array;
}
