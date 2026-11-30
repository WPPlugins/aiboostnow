<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

interface HealthCheck
{
    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<TrackingIdsPort> $trackingIds
     */
    public function row(string $group, string $title, Artefacts $seen, array $settings, array $trackingIds): ?HealthRow;
}
