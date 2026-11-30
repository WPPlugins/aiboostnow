<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressAdminPage;
use AiBoost\V1\WordPress\WordPressContainer;

defined('ABSPATH') or die;

return new Organ(
    name: 'admin',
    hooks: static function (WordPressContainer $container): void {
        WordPressAdminPage::wire($container);
    },
);
