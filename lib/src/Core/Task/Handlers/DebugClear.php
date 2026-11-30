<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Log\ErrorLogReadPort;
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class DebugClear implements TaskHandler
{
    public function __construct(private readonly ErrorLogReadPort $log)
    {
    }

    public function answer(TaskRequest $request): array
    {
        if (!$request->asker->may(Right::SuperUser)) {
            return ['ok' => false, 'reason' => Right::SuperUser->refusal()];
        }

        $why = $this->log->unusableReason();
        if ($why !== '') {
            return ['ok' => false, 'reason' => $why];
        }

        if (!$this->log->clear()) {
            return ['ok' => false, 'reason' => 'write'];
        }

        return ['ok' => true, 'summary' => $this->log->summary()];
    }
}
