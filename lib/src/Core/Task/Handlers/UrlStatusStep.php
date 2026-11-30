<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Http\OwnOrigin;
use AiBoost\V1\Core\Preview\AnalysisSite;
use AiBoost\V1\Core\Served\SiteFilesPort;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\UrlCheck\ScanJob;
use AiBoost\V1\Core\UrlCheck\ScanStep;
use AiBoost\V1\Core\UrlCheck\ScanStorePort;
use AiBoost\V1\Core\UrlCheck\ScanTableShape;

defined('ABSPATH') or die;

final class UrlStatusStep implements TaskHandler
{
    public const BATCH = 5;

    public function __construct(
        private readonly ScanStorePort $store,
        private readonly string $siteRoot,
        private readonly SiteFilesPort $files
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $state = $this->store->usable();
        if ($state !== ScanTableShape::OK) {
            return ['ok' => false, 'reason' => $state];
        }

        $id  = $request->fields->int('id');
        $job = $id > 0 ? $this->store->read($id) : $this->store->latest();
        if ($job === null) {
            return ['ok' => false, 'reason' => 'no-scan'];
        }
        if ($job->status !== ScanJob::RUNNING) {
            return ['ok' => true, 'job' => $job->toSummary()];
        }

        $origin = OwnOrigin::of($this->siteRoot);
        if ($origin === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $results = ScanStep::read(
            $origin,
            \array_slice($job->queue, 0, self::BATCH),
            AnalysisSite::read($origin, $this->files),
            UrlStatusCheck::TIMEOUT
        );

        return ['ok' => true, 'job' => $this->store->advance($job->id, $results)?->toSummary()];
    }
}
