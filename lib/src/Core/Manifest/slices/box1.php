<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('ABSPATH') or die;

require_once __DIR__ . '/../../Box1/BusinessTypes.php';
require_once __DIR__ . '/../../Box1/BusinessDetails.php';
require_once __DIR__ . '/../../Box1/OpeningHours.php';

/**
 * @return array<string,mixed>
 */
$abV1IdentityField = static function (
    string $key,
    string $section,
    string $type = 'text',
    ?string $labelKey = null
): array {
    $upper = strtoupper($key);

    return [
        'key'            => $key,
        'portable'       => $type !== 'media',
        'tab'            => 'box1',
        'section'        => $section,
        'type'           => $type,
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => $labelKey ?? 'AIBOOST_V1_' . $upper . '_LABEL',
    ];
};

/**
 * @param array<string,string> $options for a `select`, value => language key
 * @return array<string,mixed>
 */
$abV1DetailField = static function (string $key, string $type = 'text', array $options = []): array {
    $upper = strtoupper($key);

    $field = [
        'key'            => $key,
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'details',
        'type'           => $type,
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_' . $upper . '_LABEL',
        'dependsOn'      => 'enable_schema',
    ];
    if ($options !== []) {
        $field['options'] = $options;
    }

    return $field;
};

/**
 * @phpstan-return array<string,mixed>
 */
$abV1HoursField = static function (string $key, string $type): array {
    $upper = strtoupper($key);

    return [
        'key'            => $key,
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'hours',
        'type'           => $type,
        'default'        => $type === 'toggle' ? '0' : '',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_' . $upper . '_LABEL',
        'dependsOn'      => 'enable_schema',
    ];
};

$abV1YesNo = [
    ''      => 'AIBOOST_V1_BOX1_OPT_UNSET',
    'true'  => 'AIBOOST_V1_BOX1_OPT_YES',
    'false' => 'AIBOOST_V1_BOX1_OPT_NO',
];

return [
    [
'key'            => 'enable_schema',
'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'general',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SCHEMA_MASTER_ENABLE',
    ],
    [
        'key'            => 'schema_type',
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'general',
        'type'           => 'select',
        'default'        => '',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SCHEMA_TYPE_LABEL',
        'options'        => ['' => 'AIBOOST_V1_SCHEMA_TYPE_OPTION_UNSET']
            + \AiBoost\V1\Core\Box1\BusinessTypes::optionKeys(),
    ],
    [
        'key'            => 'website_schema_enabled',
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'general',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SCHEMA_WEBSITE_ENABLE',
        'dependsOn'      => 'enable_schema',
    ],
    [
        'key'            => 'webpage_schema_enabled',
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'general',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_WEBPAGE_SCHEMA_ENABLED_LABEL',
        'dependsOn'      => 'enable_schema',
    ],
    [
        'key'            => 'article_schema_enabled',
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'general',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_SCHEMA_ARTICLE_ENABLE',
        'dependsOn'      => 'enable_schema',
    ],
    [
        'key'            => 'breadcrumb_schema_enabled',
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'general',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_BREADCRUMB_SCHEMA_ENABLED_LABEL',
        'dependsOn'      => 'enable_schema',
    ],

    $abV1IdentityField('org_name', 'identity', 'text', 'COM_AIBOOST_ORG_NAME'),
    $abV1IdentityField('org_description', 'identity', 'textarea'),
    $abV1IdentityField('org_legal_name', 'identity'),
    $abV1IdentityField('org_founding_date', 'identity'),
    $abV1IdentityField('org_vat_id', 'identity'),
    $abV1IdentityField('org_logo', 'identity', 'media', 'COM_AIBOOST_ORG_LOGO'),
    $abV1IdentityField('org_logo_alt', 'identity'),
    $abV1IdentityField('org_image', 'identity', 'media'),

    $abV1IdentityField('org_url', 'contact', 'text', 'COM_AIBOOST_ORG_URL'),
    $abV1IdentityField('org_email', 'contact'),
    $abV1IdentityField('org_phone', 'contact'),
    $abV1IdentityField('org_map_url', 'contact'),

    $abV1IdentityField('org_address_street', 'address'),
    $abV1IdentityField('org_address_city', 'address'),
    $abV1IdentityField('org_address_state', 'address'),
    $abV1IdentityField('org_address_zip', 'address'),
    $abV1IdentityField('org_address_country', 'address'),
    $abV1IdentityField('org_latitude', 'address', 'text', 'COM_AIBOOST_ORG_LATITUDE'),
    $abV1IdentityField('org_longitude', 'address', 'text', 'COM_AIBOOST_ORG_LONGITUDE'),

    [
        'key'            => 'schema_special_hours',
        'portable'       => true,
        'tab'            => 'box1',
        'section'        => 'hours',
        'type'           => 'json',
        'default'        => '[]',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_SCHEMA_SPECIAL_HOURS_LABEL',
        'dependsOn'      => 'enable_schema',
    ],

    ...array_map(
        static fn (string $key): array => $abV1HoursField(
            $key,
            str_ends_with($key, '_closed') ? 'toggle' : 'text'
        ),
        \AiBoost\V1\Core\Box1\OpeningHours::weeklyKeys()
    ),

    $abV1DetailField('specific_price_range', 'select', [
        ''      => 'AIBOOST_V1_BOX1_OPT_UNSET',
        '$'     => 'AIBOOST_V1_BOX1_PRICE_1',
        '$$'    => 'AIBOOST_V1_BOX1_PRICE_2',
        '$$$'   => 'AIBOOST_V1_BOX1_PRICE_3',
        '$$$$'  => 'AIBOOST_V1_BOX1_PRICE_4',
    ]),
    $abV1DetailField('specific_area_served'),
    $abV1DetailField('specific_payment_accepted'),
    $abV1DetailField('specific_currencies_accepted'),

    $abV1DetailField('specific_number_of_employees', 'number'),
    $abV1DetailField('specific_slogan'),
    $abV1DetailField('specific_award'),

    $abV1IdentityField('social_facebook', 'social'),
    $abV1IdentityField('social_instagram', 'social'),
    $abV1IdentityField('social_youtube', 'social'),
    $abV1IdentityField('social_twitter', 'social'),
    $abV1IdentityField('social_linkedin', 'social'),
    $abV1IdentityField('social_tiktok', 'social'),
];
