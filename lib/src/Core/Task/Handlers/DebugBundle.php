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
use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Log\ErrorLogReadPort;
use AiBoost\V1\Core\Log\LogQuery;
use AiBoost\V1\Core\Log\SupportBundle;
use AiBoost\V1\Core\Settings\SettingsRead;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class DebugBundle implements TaskHandler
{
    public function __construct(
        private readonly SettingsStore $store,
        private readonly ErrorLogReadPort $log,
        private readonly DebugHostPort $host,
        private readonly HealthLastRun $lastRun
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        if (!$request->asker->may(Right::SuperUser)) {
            return ['ok' => false, 'reason' => Right::SuperUser->refusal()];
        }

        $read = $this->store->readRaw();
        if ($read->state() === SettingsRead::UNREADABLE) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $now = $request->now()->setTimezone(new \DateTimeZone('UTC'));

        return [
            'ok'   => true,
            'file' => SupportBundle::build(
                $read->settings(),
                DebugEnvironment::of($this->host),
                $this->host->plugins(),
                $this->log->summary(),
                $this->log->read(LogQuery::of(limit: SupportBundle::EVENTS))['rows'],
                $this->lastRun->read(),
                $now->format(\DateTimeInterface::ATOM)
            ),
            'filename' => 'aiboost-support-bundle-' . $now->format('Y-m-d') . '.json',
        ];
    }
}
