<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Page\SiteShapePort;
use AiBoost\V1\Core\Sitemap\SitemapItem;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\UrlCheck\ScanQueue;
use AiBoost\V1\Core\UrlCheck\ScanStorePort;
use AiBoost\V1\Core\UrlCheck\ScanTableShape;

defined('ABSPATH') or die;

final class UrlStatusStart implements TaskHandler
{
    public const ADDRESS_CAP = 500;

    /** @phpstan-param \Closure():iterable<SitemapItem> $addresses every address the site's sitemap lists, read only once the run may start */
    public function __construct(
        private readonly ScanStorePort $store,
        private readonly SiteShapePort $shape,
        private readonly \Closure $addresses
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $state = $this->store->usable();
        if ($state !== ScanTableShape::OK) {
            return ['ok' => false, 'reason' => $state];
        }

        $open = $this->store->running();
        if ($open !== null) {
            return ['ok' => false, 'reason' => 'already-running', 'job' => $open->toSummary()];
        }

        $found = ScanQueue::of(($this->addresses)(), self::ADDRESS_CAP, $this->shape->basePath(), $this->shape->sefLanguagePrefixes());
        if ($found['queue'] === []) {
            return ['ok' => false, 'reason' => 'no-addresses'];
        }

        $id = $this->store->start($found['queue'], $found['truncated']);
        if ($id === null) {
            $raced = $this->store->running();
            if ($raced !== null) {
                return ['ok' => false, 'reason' => 'already-running', 'job' => $raced->toSummary()];
            }

            return ['ok' => false, 'reason' => 'write'];
        }

        return ['ok' => true, 'job' => $this->store->read($id)?->toSummary()];
    }
}
