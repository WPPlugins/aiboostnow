<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

interface LanguageHomePort
{
    public function languageHome(string $languageTag): ?BreadcrumbStep;
}
