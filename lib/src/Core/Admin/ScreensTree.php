<?php

/**
 * @package     AiBoost\V1\Core\Admin
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Admin;

defined('ABSPATH') or die;

interface ScreensTree
{
    /** @phpstan-return array<string,array{tab:string,titleKey:string}> screen => the settings tab it draws and its title */
    public function screens(): array;
}
