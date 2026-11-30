<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('ABSPATH') or die;

require_once __DIR__ . '/../../Sitemap/SitemapSplit.php';

use AiBoost\V1\Core\Sitemap\SitemapSplit;

return [
    [
'key'            => 'enable_sitemap',
'portable'       => true,
        'tab'            => 'sitemap',
        'section'        => 'general',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SITEMAP_ENABLE',
    ],

    [
        'key'            => 'sitemap_articles',
        'portable'       => true,
        'tab'            => 'sitemap',
        'section'        => 'content',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'COM_AIBOOST_SITEMAP_INCLUDE_ARTICLES',
    ],
    [
        'key'            => 'sitemap_categories',
        'portable'       => true,
        'tab'            => 'sitemap',
        'section'        => 'content',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'COM_AIBOOST_SITEMAP_INCLUDE_CATEGORIES',
    ],
    [
        'key'            => 'sitemap_menu_items',
        'portable'       => true,
        'tab'            => 'sitemap',
        'section'        => 'content',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'COM_AIBOOST_SITEMAP_INCLUDE_MENUS',
    ],
    [
        'key'            => 'sitemap_tags',
        'portable'       => true,
        'tab'            => 'sitemap',
        'section'        => 'content',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'COM_AIBOOST_SITEMAP_INCLUDE_TAGS',
    ],

    [
        'key'            => 'sitemap_limit',
        'portable'       => true,
        'tab'            => 'sitemap',
        'section'        => 'split',
        'type'           => 'select',
        'default'        => '0',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'AIBOOST_V1_SITEMAP_LIMIT_LABEL',
        'hintKey'        => 'AIBOOST_V1_SITEMAP_LIMIT_HINT',
        'options'        => SitemapSplit::limitOptionKeys(),
    ],

    [
        'key'            => 'sitemap_exclude_articles',
        'portable'       => false,
        'tab'            => 'sitemap',
        'section'        => 'exclusions',
        'type'           => 'picker',
        'picks'          => 'article',
        'multi'          => true,
        'default'        => '',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'AIBOOST_V1_SITEMAP_EXCLUDE_ARTICLES_LABEL',
    ],
    [
        'key'            => 'sitemap_exclude_categories',
        'portable'       => false,
        'tab'            => 'sitemap',
        'section'        => 'exclusions',
        'type'           => 'picker',
        'picks'          => 'category',
        'multi'          => true,
        'default'        => '',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'AIBOOST_V1_SITEMAP_EXCLUDE_CATEGORIES_LABEL',
    ],
    [
        'key'            => 'sitemap_exclude_menu_items',
        'portable'       => false,
        'tab'            => 'sitemap',
        'section'        => 'exclusions',
        'type'           => 'picker',
        'picks'          => 'menuitem',
        'multi'          => true,
        'default'        => '',
        'tier'           => 'free',
        'dependsOn'      => 'enable_sitemap',
        'labelKey'       => 'AIBOOST_V1_SITEMAP_EXCLUDE_MENU_ITEMS_LABEL',
    ],
];
