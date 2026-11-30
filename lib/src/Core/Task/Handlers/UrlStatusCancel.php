<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\UrlCheck\ScanStorePort;
use AiBoost\V1\Core\UrlCheck\ScanTableShape;

defined('ABSPATH') or die;

final class UrlStatusCancel implements TaskHandler
{
    public function __construct(private readonly ScanStorePort $store)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $state = $this->store->usable();
        if ($state !== ScanTableShape::OK) {
            return ['ok' => false, 'reason' => $state];
        }

        $id  = $request->fields->int('id');
        $job = $id > 0 ? $this->store->read($id) : $this->store->latest();

        return ['ok' => true, 'job' => $job === null ? null : $this->store->cancel($job->id)?->toSummary()];
    }
}
