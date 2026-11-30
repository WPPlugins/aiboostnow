<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Admin\DebugHostPort;
use AiBoost\V1\Core\Served\RobotsPublisher;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class DebugRobots implements TaskHandler
{
    public function __construct(
        private readonly RobotsPublisher $robots,
        private readonly DebugHostPort $host
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        return [
            'ok'                            => true,
            'silenceEmptiesIt'              => $this->robots->silenceEmptiesIt(),
            $this->host->shippedRobotsKey() => $this->robots->hasShippedDefault(),
        ];
    }
}
