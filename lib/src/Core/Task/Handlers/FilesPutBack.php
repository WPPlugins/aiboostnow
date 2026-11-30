<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Log\ErrorLogPort;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Served\FileSetAside;
use AiBoost\V1\Core\Served\SetAsideFilesPort;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class FilesPutBack implements TaskHandler
{
    public function __construct(
        private readonly SettingsStore $store,
        private readonly SetAsideFilesPort $files,
        private readonly ErrorLogPort $log
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $read = $this->store->read();
        if ($read->isUnreadable()) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        return (new FileSetAside($this->files, $this->log, LogPolicy::enabled($read->settings()), $request->now()->getTimestamp()))
            ->putBack($request->posted->string('file'));
    }
}
