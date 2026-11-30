<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Admin\DebugEnvironment;
use AiBoost\V1\Core\Admin\DebugHostPort;
use AiBoost\V1\Core\Log\ErrorLogReadPort;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class DebugInfo implements TaskHandler
{
    public function __construct(
        private readonly SettingsStore $store,
        private readonly ErrorLogReadPort $log,
        private readonly DebugHostPort $host
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        if (!$request->asker->may(Right::SuperUser)) {
            return ['ok' => false, 'reason' => Right::SuperUser->refusal()];
        }

        $settings = $this->store->read()->settings();

        $answer = [
            'ok'          => true,
            'environment' => DebugEnvironment::of($this->host),
            'plugins'     => $this->host->plugins(),
            'settings'    => [
                LogPolicy::KEY_ENABLED        => LogPolicy::enabled($settings) ? '1' : '0',
                MasterSwitch::KEY             => MasterSwitch::isSilent($settings) ? '1' : '0',
                DebugFlags::KEY_HIDE_COMMENTS => (string) ($settings[DebugFlags::KEY_HIDE_COMMENTS] ?? '') === '1' ? '1' : '0',
            ],
            'summary'     => $this->log->summary(),
            'logUnusable' => $this->log->unusableReason(),
            'retention'   => [
                'days' => LogPolicy::RETENTION_DAYS,
                'rows' => LogPolicy::RETENTION_ROWS,
            ],
        ];

        $table = $this->host->logTable();
        if ($table !== null) {
            $answer['logTable'] = $table;
        }

        return $answer;
    }
}
