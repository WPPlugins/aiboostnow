<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

interface WordPressLanguagesScreen
{
    /** @phpstan-return string the admin address of the active language plugin's screen that adds a language, '' with none active */
    public function address(): string;
}
