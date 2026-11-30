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
        'key'            => 'enable_llms',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'llms',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_ENABLE_LLMS_LABEL',
        'descriptionKey' => 'AIBOOST_V1_ENABLE_LLMS_DESC',
    ],
    [
        'key'            => 'llms_follow_sitemap',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'llms',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_LLMS_FOLLOW_SITEMAP_LABEL',
        'descriptionKey' => 'AIBOOST_V1_LLMS_FOLLOW_SITEMAP_DESC',
    ],
    [
        'key'            => 'llms_description',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'llms',
        'type'           => 'textarea',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_LLMS_DESCRIPTION_LABEL',
        'dependsOn'      => 'enable_llms',
    ],
    [
        'key'            => 'llms_recent_articles',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'llms',
        'type'           => 'select',
        'default'        => '10',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_LLMS_RECENT_ARTICLES_LABEL',
        'hintKey'        => 'AIBOOST_V1_LLMS_RECENT_ARTICLES_HINT',
        'dependsOn'      => 'enable_llms',
        'options'        => [
            '0'   => 'AIBOOST_V1_LLMS_RECENT_ARTICLES_OPTION_0',
            '5'   => 'AIBOOST_V1_LLMS_RECENT_ARTICLES_OPTION_5',
            '10'  => 'AIBOOST_V1_LLMS_RECENT_ARTICLES_OPTION_10',
            '25'  => 'AIBOOST_V1_LLMS_RECENT_ARTICLES_OPTION_25',
            '50'  => 'AIBOOST_V1_LLMS_RECENT_ARTICLES_OPTION_50',
        ],
    ],
    [
        'key'            => 'llms_include_about',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'llms',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_LLMS_INCLUDE_ABOUT_LABEL',
        'descriptionKey' => 'AIBOOST_V1_LLMS_INCLUDE_ABOUT_DESC',
        'dependsOn'      => 'enable_llms',
    ],

    [
        'key'            => 'enable_indexnow',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'indexnow',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_ENABLE_INDEXNOW_LABEL',
    ],
    [
        'key'            => 'indexnow_key',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'indexnow',
        'type'           => 'text',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_INDEXNOW_KEY_LABEL',
        'dependsOn'      => 'enable_indexnow',
    ],
    [
        'key'            => 'indexnow_auto_submit',
        'portable'       => true,
        'tab'            => 'ai',
        'section'        => 'indexnow',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_INDEXNOW_AUTO_SUBMIT_LABEL',
        'dependsOn'      => 'indexnow_key',
    ],
];
