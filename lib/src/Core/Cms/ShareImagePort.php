<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

interface ShareImagePort
{
    /**
     * @param string $normalisedPath a root-relative media path, already put
     */
    public function resolve(string $normalisedPath): ?ShareImage;
}
