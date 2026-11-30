<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Page\RobotsChoice;
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressContent;
use AiBoost\V1\WordPress\WordPressField;
use AiBoost\V1\WordPress\WordPressPageDescription;
use AiBoost\V1\WordPress\WordPressPageRobots;
use AiBoost\V1\WordPress\WordPressPostBox;
use AiBoost\V1\WordPress\WordPressRequest;

defined('ABSPATH') or die;

return new Organ(
    name: 'post box',
    hooks: static function (WordPressContainer $container): void {
        WordPressPostBox::wire($container);
    },
    fields: [
        WordPressField::ON_POST => [
            new WordPressField(
                WordPressPageDescription::META_KEY,
                WordPressField::TEXTAREA,
                'AIBOOST_WP_BOX_HEADING_PAGE_SEO',
                'AIBOOST_WP_FIELD_DESCRIPTION_LABEL',
                'AIBOOST_WP_FIELD_DESCRIPTION_HELP',
                helpOn: ['page' => 'AIBOOST_WP_PAGE_DESCRIPTION_HELP', WordPressField::ANY_OTHER => 'AIBOOST_WP_ITEM_DESCRIPTION_HELP'],
            ),
            new WordPressField(
                WordPressPageRobots::META_KEY,
                WordPressField::CHOICE,
                'AIBOOST_WP_BOX_HEADING_PAGE_SEO',
                'AIBOOST_WP_FIELD_ROBOTS_LABEL',
                'AIBOOST_WP_FIELD_ROBOTS_HELP',
                choices: WordPressField::choicesOf([
                    RobotsChoice::apply(RobotsChoice::DEFAULT)          => 'AIBOOST_WP_ROBOTS_OPT_USE_GLOBAL',
                    RobotsChoice::apply(RobotsChoice::INDEX_FOLLOW)     => 'AIBOOST_WP_ROBOTS_OPT_INDEX_FOLLOW',
                    RobotsChoice::apply(RobotsChoice::NOINDEX_FOLLOW)   => 'AIBOOST_WP_ROBOTS_OPT_NOINDEX_FOLLOW',
                    RobotsChoice::apply(RobotsChoice::INDEX_NOFOLLOW)   => 'AIBOOST_WP_ROBOTS_OPT_INDEX_NOFOLLOW',
                    RobotsChoice::apply(RobotsChoice::NOINDEX_NOFOLLOW) => 'AIBOOST_WP_ROBOTS_OPT_NOINDEX_NOFOLLOW',
                ]),
                shown: static fn (string $stored): string => RobotsChoice::apply(RobotsChoice::fromStored($stored)),
                helpOn: ['page' => 'AIBOOST_WP_PAGE_ROBOTS_HELP', WordPressField::ANY_OTHER => 'AIBOOST_WP_ITEM_ROBOTS_HELP'],
            ),
            new WordPressField(
                WordPressRequest::MAIN_CATEGORY_META,
                WordPressField::CHOICE,
                'AIBOOST_WP_BOX_HEADING_PAGE_SEO',
                'AIBOOST_WP_FIELD_MAIN_CATEGORY_LABEL',
                'AIBOOST_WP_FIELD_MAIN_CATEGORY_HELP',
                only: ['post'],
                choices: static function (object $post, TextProviderPort $text): array {
                    $choices = ['' => $text->translate('AIBOOST_WP_MAIN_CATEGORY_OPT_DEFAULT')];
                    foreach ($post instanceof \WP_Post ? get_the_category($post->ID) : [] as $category) {
                        $choices[(string) $category->term_id] = WordPressPageDescription::text($category->name);
                    }

                    return $choices;
                },
            ),
            new WordPressField(
                WordPressContent::SCHEMA_TYPE_META,
                WordPressField::CHOICE,
                'AIBOOST_WP_BOX_HEADING_STRUCTURED_DATA',
                'AIBOOST_WP_FIELD_SCHEMA_TYPE_LABEL',
                'AIBOOST_WP_FIELD_SCHEMA_TYPE_HELP',
                only: ['post', 'page'],
                choices: static fn (object $post, TextProviderPort $text): array => [
                    ''                             => $text->translate($post instanceof \WP_Post && $post->post_type === 'post' ? 'AIBOOST_WP_SCHEMA_TYPE_OPT_DEFAULT_POST' : 'AIBOOST_WP_SCHEMA_TYPE_OPT_DEFAULT_PAGE'),
                    WordPressContent::ARTICLE      => $text->translate('AIBOOST_WP_SCHEMA_TYPE_OPT_ARTICLE'),
                    WordPressContent::BLOG_POSTING => $text->translate('AIBOOST_WP_SCHEMA_TYPE_OPT_BLOG'),
                ],
                helpOn: ['page' => 'AIBOOST_WP_PAGE_SCHEMA_TYPE_HELP'],
            ),
        ],
    ],
);
