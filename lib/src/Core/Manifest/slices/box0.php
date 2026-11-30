<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('ABSPATH') or die;

/**
 * @return array<string,mixed>
 */
$abV1TemplateField = static function (string $key, string $type, string $labelKey): array {
    return [
        'key'            => $key,
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'templates',
        'type'           => $type,
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => $labelKey,
    ];
};

return [
    [
        'key'            => 'enable_titles',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'general',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_TITLES_ENABLE',
    ],

    $abV1TemplateField('title_template_home', 'text', 'AIBOOST_V1_BOX0_TITLE_TEMPLATE_HOME_LABEL'),
    $abV1TemplateField('title_template_article', 'text', 'AIBOOST_V1_BOX0_TITLE_TEMPLATE_ARTICLE_LABEL'),
    $abV1TemplateField('title_template_category', 'text', 'AIBOOST_V1_BOX0_TITLE_TEMPLATE_CATEGORY_LABEL'),
    $abV1TemplateField('title_template_search', 'text', 'AIBOOST_V1_BOX0_TITLE_TEMPLATE_SEARCH_LABEL'),
    $abV1TemplateField('title_template_tag', 'text', 'AIBOOST_V1_BOX0_TITLE_TEMPLATE_TAG_LABEL'),
    $abV1TemplateField('title_template_default', 'text', 'AIBOOST_V1_BOX0_TITLE_TEMPLATE_DEFAULT_LABEL'),

    [
        'key'            => 'title_separator',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'templates',
        'type'           => 'text',
        'default'        => ' | ',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_TITLE_SEPARATOR_LABEL',
    ],
    [
        'key'            => 'title_template_maxlen',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'templates',
        'type'           => 'number',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_TITLE_MAXLEN_LABEL',
    ],

    $abV1TemplateField('meta_desc_template_home', 'textarea', 'AIBOOST_V1_BOX0_META_DESC_TEMPLATE_HOME_LABEL'),
    $abV1TemplateField('meta_desc_template_article', 'textarea', 'AIBOOST_V1_BOX0_META_DESC_TEMPLATE_ARTICLE_LABEL'),
    $abV1TemplateField('meta_desc_template_category', 'textarea', 'AIBOOST_V1_BOX0_META_DESC_TEMPLATE_CATEGORY_LABEL'),
    $abV1TemplateField('meta_desc_template_search', 'textarea', 'AIBOOST_V1_BOX0_META_DESC_TEMPLATE_SEARCH_LABEL'),
    $abV1TemplateField('meta_desc_template_tag', 'textarea', 'AIBOOST_V1_BOX0_META_DESC_TEMPLATE_TAG_LABEL'),
    $abV1TemplateField('meta_desc_template_default', 'textarea', 'AIBOOST_V1_BOX0_META_DESC_TEMPLATE_DEFAULT_LABEL'),

    [
        'key'            => 'meta_desc_maxlen',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'templates',
        'type'           => 'number',
        'default'        => '160',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_META_DESC_MAXLEN_LABEL',
    ],

    [
        'key'            => 'enable_canonical',
        'portable'       => true,
        'tab'            => 'box0',
        'dependsOn'      => 'enable_titles',
        'section'        => 'canonical',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_ENABLE_CANONICAL_LABEL',
    ],

    [
        'key'            => 'noindex_search',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'indexing',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_NOINDEX_SEARCH_LABEL',
    ],
    [
        'key'            => 'noindex_tag',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'indexing',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_NOINDEX_TAG_LABEL',
    ],
    [
        'key'            => 'noindex_author',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'indexing',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_NOINDEX_AUTHOR_LABEL',
        'hostTrait'      => 'author-archives',
    ],
    [
        'key'            => 'noindex_date',
        'portable'       => true,
        'tab'            => 'box0',
        'section'        => 'indexing',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BOX0_NOINDEX_DATE_LABEL',
        'hostTrait'      => 'date-archives',
    ],
];
