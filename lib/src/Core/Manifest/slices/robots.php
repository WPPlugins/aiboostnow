<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('ABSPATH') or die;

require_once __DIR__ . '/../../Ai/AiSettings.php';

$abV1Signal = static function (string $key): array {
    $upper = strtoupper($key);

    return [
        'key'            => $key,
        'portable'       => true,
        'tab'            => 'robots',
        'section'        => 'signals',
        'type'           => 'select',
        'default'        => \AiBoost\V1\Core\Ai\AiSettings::SIGNAL_UNSET,
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_' . $upper . '_LABEL',
        'dependsOn'      => 'enable_content_signals',
        'options'        => [
            \AiBoost\V1\Core\Ai\AiSettings::SIGNAL_UNSET => 'AIBOOST_V1_CONTENT_SIGNAL_OPTION_UNSET',
            'yes'                                       => 'AIBOOST_V1_CONTENT_SIGNAL_OPTION_YES',
            'no'                                        => 'AIBOOST_V1_CONTENT_SIGNAL_OPTION_NO',
        ],
    ];
};

return [
    [
        'key'            => 'enable_robots',
        'portable'       => true,
        'tab'            => 'robots',
        'section'        => 'robots',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_ENABLE_ROBOTS_LABEL',
        'descriptionKey' => 'AIBOOST_V1_ENABLE_ROBOTS_DESC',
    ],
    [
        'key'            => 'robots_bot_rules',
        'portable'       => true,
        'tab'            => 'robots',
        'section'        => 'crawlers',
        'type'           => 'json',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_ROBOTS_BOT_RULES_LABEL',
        'dependsOn'      => 'enable_robots',
    ],
    [
        'key'            => 'robots_scraper_rules',
        'portable'       => true,
        'tab'            => 'robots',
        'section'        => 'seo',
        'type'           => 'json',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_ROBOTS_SCRAPER_RULES_LABEL',
        'dependsOn'      => 'enable_robots',
    ],

    [
        'key'            => 'enable_content_signals',
        'portable'       => true,
        'tab'            => 'robots',
        'section'        => 'signals',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_ENABLE_CONTENT_SIGNALS_LABEL',
        'dependsOn'      => 'enable_robots',
    ],
    $abV1Signal('content_signal_search'),
    $abV1Signal('content_signal_ai_input'),
    $abV1Signal('content_signal_ai_train'),
];
