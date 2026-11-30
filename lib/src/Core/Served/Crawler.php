<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class Crawler
{
    public function __construct(
        public readonly string $id,
        public readonly string $userAgent,
        public readonly string $vendor,
        public readonly string $purposeKey,
        public readonly string $family,
        public readonly string $noteKey = '',
        public readonly string $descriptionKey = ''
    ) {
    }
}
