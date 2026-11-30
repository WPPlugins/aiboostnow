<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

interface SettingsSourcePort
{
    /**
     * @return string '' when there is genuinely no row yet.
     * @throws \Throwable when the read itself failed. Throwing is required, not
     */
    public function readRawJson(): string;
}
