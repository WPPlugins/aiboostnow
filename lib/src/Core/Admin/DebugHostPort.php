<?php

/**
 * @package     AiBoost\V1\Core\Admin
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Admin;

defined('ABSPATH') or die;

interface DebugHostPort
{
    public function cmsVersionKey(): string;

    public function cmsVersion(): string;

    public function runningVersion(): string;

    public function serverSoftware(): string;

    /** @phpstan-return array<int,array{element:string, label:string, enabled:bool}> */
    public function plugins(): array;

    public function shippedRobotsKey(): string;

    public function shippedRobotsChoice(): string;

    public function logTable(): ?string;
}
