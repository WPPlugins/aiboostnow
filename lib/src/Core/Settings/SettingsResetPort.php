<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

interface SettingsResetPort
{
    /**
     * @throws \Throwable when the delete itself failed. Throwing is required:
     */
    public function deleteRow(ResetScope $scope): void;

    public function rowExists(): bool;

    /**
     * @phpstan-param array<string,mixed> $before
     * @phpstan-return array<string,mixed>
     */
    public function leftByTheReset(array $before): array;
}
