<?php

/**
 * Plugin Name:       AiBoostNow: SEO & AI
 * Plugin URI:        https://aiboostnow.com/wordpress
 * Description:       Makes your site readable to search engines and AI agents.
 * Version:           1.2.1
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Author:            AI Boost Team
 * Author URI:        https://aiboostnow.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @copyright           (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license             GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('ABSPATH') or die;

if (class_exists(\AiBoost\V1\Autoloader::class, false)) {
    return;
}

require_once __DIR__ . '/lib/src/Autoloader.php';

\AiBoost\V1\Autoloader::register();
\AiBoost\V1\WordPress\WordPressPlugin::boot(__FILE__);
