<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;

defined('ABSPATH') or die;

return new Organ(
    name: 'settings',
    hooks: static function (WordPressContainer $container): void {
        add_action('plugins_loaded', static function () use ($container): void {
            $container->buildWhatThisVersionAdds();
        });
    },
    activate: static function (WordPressContainer $container): void {
        $container->tables()->create();
    },
    uninstall: static function (WordPressContainer $container): void {
        $container->tables()->dropLogs();
        delete_option(WordPressContainer::BUILT_BY);
    },
);
