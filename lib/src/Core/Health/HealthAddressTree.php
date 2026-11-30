<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

interface HealthAddressTree
{
    /** @phpstan-return array<string,string> what the run asks, a HealthTree constant => the address it reads there, relative to the site's root */
    public function healthAddresses(): array;
}
