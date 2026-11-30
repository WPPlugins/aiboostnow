<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

interface AnswersAnAddress
{
    /** @phpstan-param string $path relative to the site's base, no leading slash, no query */
    public function answers(string $path): ?ClaimedAddress;
}
