<?php

/**
 * @package     AiBoost\V1\Core\Hold
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Hold;

defined('ABSPATH') or die;

interface HoldRowPort
{
    public function readRawJson(): string;

    public function writeRawJson(string $json): void;
}
