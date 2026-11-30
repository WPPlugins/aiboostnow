<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

final class ShareImage
{
    public function __construct(
        public readonly string $url,
        public readonly int $width = 0,
        public readonly int $height = 0,
        public readonly string $mimeType = '',
        public readonly bool $verified = true,
    ) {
    }
}
