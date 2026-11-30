<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

defined('ABSPATH') or die;

require_once __DIR__ . '/../../Log/Severity.php';

return [
    [
        'key'            => 'hide_comments',
        'portable'       => true,
        'tab'            => 'core',
        'section'        => 'output',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'AIBOOST_V1_CORE_HIDE_COMMENTS_LABEL',
    ],
    [
        'key'            => 'master_output_disabled',
        'portable'       => true,
        'tab'            => 'core',
        'section'        => 'output',
        'type'           => 'toggle',
        'default'        => '0',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_HEALTH_MASTER_LABEL',
    ],
    [
        'key'            => 'error_log_enabled',
        'portable'       => true,
        'tab'            => 'core',
        'section'        => 'debug',
        'type'           => 'toggle',
        'default'        => '1',
        'tier'           => 'free',
        'labelKey'       => 'COM_AIBOOST_DEBUG_ERROR_LOG_ENABLED_LABEL',
    ],
];
