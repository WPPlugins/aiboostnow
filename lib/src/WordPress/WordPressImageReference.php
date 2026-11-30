<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Box2\ImageReferenceCleaner;

defined('ABSPATH') or die;

final class WordPressImageReference implements ImageReferenceCleaner
{
    public function clean(string $stored): string
    {
        $stored = trim($stored);
        if ($stored === '' || !ctype_digit($stored)) {
            return $stored;
        }

        $url = (int) $stored > 0 ? wp_get_attachment_url((int) $stored) : false;

        return \is_string($url) ? $url : '';
    }
}
