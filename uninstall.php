<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') or die;

if (!class_exists(\AiBoost\V1\Autoloader::class, false)) {
    require_once __DIR__ . '/lib/src/Autoloader.php';
    \AiBoost\V1\Autoloader::register();
} elseif (!\in_array(realpath(__DIR__ . '/lib/src/Autoloader.php'), get_included_files(), true)) {
    return;
}

\AiBoost\V1\WordPress\WordPressPlugin::uninstall(\AiBoost\V1\WordPress\WordPressContainer::forRequest(plugin_dir_path(__FILE__)), plugin_dir_path(__FILE__));
