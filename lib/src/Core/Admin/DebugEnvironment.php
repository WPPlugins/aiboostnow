<?php

/**
 * @package     AiBoost\V1\Core\Admin
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Admin;

defined('ABSPATH') or die;

final class DebugEnvironment
{
    /** @phpstan-return array<string,string> */
    public static function of(DebugHostPort $host): array
    {
        return [
            'aiboost'                => $host->runningVersion(),
            $host->cmsVersionKey()   => $host->cmsVersion(),
            'php'                    => PHP_VERSION,
            'server'                 => $host->serverSoftware(),
            'memoryLimit'            => (string) (ini_get('memory_limit') ?: ''),
            'maxExecutionTime'       => (string) (ini_get('max_execution_time') ?: ''),
        ];
    }
}
