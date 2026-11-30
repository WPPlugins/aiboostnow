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
        'key'            => 'enable_verification',
        'portable'       => true,
        'tab'            => 'box4',
        'section'        => 'verification',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_ENABLE_VERIFICATION_LABEL',
        'descriptionKey' => 'AIBOOST_V1_ENABLE_VERIFICATION_DESC',
    ],
    [
        'key'            => 'gsc_verification_codes',
        'portable'       => true,
        'tab'            => 'box4',
        'section'        => 'verification',
        'type'           => 'repeat',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_GSC_VERIFICATION_CODES_LABEL',
        'hintKey'        => 'AIBOOST_V1_GSC_VERIFICATION_CODES_HINT',
        'placeholderKey' => 'AIBOOST_V1_GSC_VERIFICATION_CODES_PH',
        'dependsOn'      => 'enable_verification',
    ],
    [
        'key'            => 'bing_verification_codes',
        'portable'       => true,
        'tab'            => 'box4',
        'section'        => 'verification',
        'type'           => 'repeat',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BING_VERIFICATION_CODES_LABEL',
        'hintKey'        => 'AIBOOST_V1_BING_VERIFICATION_CODES_HINT',
        'placeholderKey' => 'AIBOOST_V1_BING_VERIFICATION_CODES_PH',
        'dependsOn'      => 'enable_verification',
    ],
    [
        'key'            => 'gsc_additional_html',
        'portable'       => true,
        'tab'            => 'box4',
        'section'        => 'verification',
        'type'           => 'textarea',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_GSC_ADDITIONAL_HTML_LABEL',
        'hintKey'        => 'AIBOOST_V1_GSC_ADDITIONAL_HTML_HINT',
        'placeholderKey' => 'AIBOOST_V1_GSC_ADDITIONAL_HTML_PH',
        'dependsOn'      => 'enable_verification',
    ],
    [
        'key'            => 'fb_domain_verification',
        'portable'       => true,
        'tab'            => 'box4',
        'section'        => 'verification',
        'type'           => 'text',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_FB_DOMAIN_VERIFICATION_LABEL',
        'hintKey'        => 'AIBOOST_V1_FB_DOMAIN_VERIFICATION_HINT',
        'placeholderKey' => 'AIBOOST_V1_FB_DOMAIN_VERIFICATION_PH',
        'dependsOn'      => 'enable_verification',
    ],
];
