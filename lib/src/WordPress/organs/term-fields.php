<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Page\RobotsChoice;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressField;
use AiBoost\V1\WordPress\WordPressPageDescription;
use AiBoost\V1\WordPress\WordPressPageRobots;
use AiBoost\V1\WordPress\WordPressTermFields;

defined('ABSPATH') or die;

return new Organ(
    name: 'term fields',
    hooks: static function (WordPressContainer $container): void {
        WordPressTermFields::wire($container);
    },
    fields: [
        WordPressField::ON_TERM => [
            new WordPressField(
                WordPressPageDescription::META_KEY,
                WordPressField::TEXTAREA,
                'AIBOOST_WP_BOX_TITLE',
                'AIBOOST_WP_FIELD_DESCRIPTION_LABEL',
                'AIBOOST_WP_TERM_DESCRIPTION_HELP',
            ),
            new WordPressField(
                WordPressPageRobots::META_KEY,
                WordPressField::CHOICE,
                'AIBOOST_WP_BOX_TITLE',
                'AIBOOST_WP_FIELD_ROBOTS_LABEL',
                'AIBOOST_WP_TERM_ROBOTS_HELP',
                choices: WordPressField::choicesOf([
                    RobotsChoice::apply(RobotsChoice::DEFAULT)          => 'AIBOOST_WP_ROBOTS_OPT_USE_GLOBAL',
                    RobotsChoice::apply(RobotsChoice::INDEX_FOLLOW)     => 'AIBOOST_WP_ROBOTS_OPT_INDEX_FOLLOW',
                    RobotsChoice::apply(RobotsChoice::NOINDEX_FOLLOW)   => 'AIBOOST_WP_ROBOTS_OPT_NOINDEX_FOLLOW',
                    RobotsChoice::apply(RobotsChoice::INDEX_NOFOLLOW)   => 'AIBOOST_WP_ROBOTS_OPT_INDEX_NOFOLLOW',
                    RobotsChoice::apply(RobotsChoice::NOINDEX_NOFOLLOW) => 'AIBOOST_WP_ROBOTS_OPT_NOINDEX_NOFOLLOW',
                ]),
                shown: static fn (string $stored): string => RobotsChoice::apply(RobotsChoice::fromStored($stored)),
            ),
        ],
    ],
);
