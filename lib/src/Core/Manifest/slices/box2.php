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
'key'            => 'enable_opengraph',
'portable'       => true,
        'tab'            => 'box2',
        'section'        => 'og',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SOCIAL_OG_ENABLE',
    ],
    [
        'key'            => 'enable_twitter_cards',
        'portable'       => true,
        'tab'            => 'box2',
        'section'        => 'twitter',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SOCIAL_TWITTER_ENABLE',
    ],
    [
        'key'            => 'site_name',
        'portable'       => true,
        'tab'            => 'box2',
        'section'        => 'og',
        'type'           => 'text',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SOCIAL_SITE_NAME',
    ],
    [
        'key'            => 'og_description_override',
        'portable'       => true,
        'tab'            => 'box2',
        'section'        => 'og',
        'type'           => 'textarea',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_OG_DESCRIPTION_OVERRIDE_LABEL',
    ],
    [
        'key'            => 'default_og_image',
        'portable'       => false,
        'tab'            => 'box2',
        'section'        => 'og',
        'type'           => 'media',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SOCIAL_OG_IMAGE',
    ],
    [
        'key'            => 'default_og_image_alt',
        'portable'       => true,
        'tab'            => 'box2',
        'section'        => 'og',
        'type'           => 'text',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SOCIAL_OG_IMAGE_ALT',
        'dependsOn'      => 'default_og_image',
    ],
    [
        'key'            => 'fb_app_id',
        'portable'       => true,
        'tab'            => 'box2',
        'section'        => 'accounts',
        'type'           => 'text',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_FB_APP_ID_LABEL',
    ],
    [
        'key'            => 'twitter_site_handle',
        'portable'       => true,
        'tab'            => 'box2',
        'section'        => 'accounts',
        'type'           => 'text',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_TWITTER_SITE_HANDLE_LABEL',
    ],
];
