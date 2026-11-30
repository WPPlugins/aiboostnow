<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('ABSPATH') or die;

return [
    [
        'key'            => 'sitemap_include_articles',
        'portable'       => false,
        'tab'            => 'pages',
        'section'        => 'sitemap-answers',
        'type'           => 'picker',
        'picks'          => 'article',
        'multi'          => true,
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_PAGES_INCLUDE_ARTICLES_LABEL',
    ],
    [
        'key'            => 'sitemap_include_categories',
        'portable'       => false,
        'tab'            => 'pages',
        'section'        => 'sitemap-answers',
        'type'           => 'picker',
        'picks'          => 'category',
        'multi'          => true,
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_PAGES_INCLUDE_CATEGORIES_LABEL',
    ],
    [
        'key'            => 'sitemap_include_menu_items',
        'portable'       => false,
        'tab'            => 'pages',
        'section'        => 'sitemap-answers',
        'type'           => 'picker',
        'picks'          => 'menuitem',
        'multi'          => true,
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_PAGES_INCLUDE_MENU_ITEMS_LABEL',
    ],
];
