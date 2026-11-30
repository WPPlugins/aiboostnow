<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressCachedPages;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressSettingsWrite;
use AiBoost\V1\WordPress\WordPressTasks;

defined('ABSPATH') or die;

return new Organ(
    name: 'cache',
    hooks: static function (WordPressContainer $container): void {
        add_action(WordPressSettingsWrite::SAVED, static function () use ($container): void {
            if (WordPressTasks::answering()) {
                return;
            }
            try {
                (new WordPressCachedPages())->forget();
            } catch (\Throwable $fault) {
                $container->recordFault(WordPressSettingsWrite::SAVED, $fault, WordPressCachedPages::LOG_SOURCE);
            }
        });
    },
);
