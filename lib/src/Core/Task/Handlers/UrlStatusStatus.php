<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Page\SiteShapePort;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\UrlCheck\EndedUnderMenuItem;
use AiBoost\V1\Core\UrlCheck\MenuItemPathsPort;
use AiBoost\V1\Core\UrlCheck\ScanStorePort;
use AiBoost\V1\Core\UrlCheck\ScanTableShape;

defined('ABSPATH') or die;

final class UrlStatusStatus implements TaskHandler
{
    public function __construct(
        private readonly ScanStorePort $store,
        private readonly SiteShapePort $shape,
        private readonly MenuItemPathsPort $menuItems
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $state = $this->store->usable();
        if ($state !== ScanTableShape::OK) {
            return ['ok' => false, 'reason' => $state];
        }

        $job = $this->store->latest()?->toArray();
        if ($job !== null) {
            $job['results'] = EndedUnderMenuItem::attach(
                $job['results'],
                $this->menuItems->published(),
                $this->shape->basePath(),
                $this->menuItems->tagsBySef($this->shape->sefLanguagePrefixes()),
                $this->menuItems->tagServedBare()
            );
        }

        return ['ok' => true, 'job' => $job];
    }
}
