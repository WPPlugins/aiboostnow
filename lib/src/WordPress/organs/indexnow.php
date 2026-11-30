<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressIndexNow;
use AiBoost\V1\WordPress\WordPressIndexNowPosts;

defined('ABSPATH') or die;

return new Organ(
    name: 'indexnow',
    hooks: static function (WordPressContainer $container): void {
        (new WordPressIndexNowPosts($container, new WordPressIndexNow()))->hook();
    },
);
