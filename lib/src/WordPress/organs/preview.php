<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Task\Handlers\PreviewAddresses;
use AiBoost\V1\Core\Task\Handlers\PreviewAiAccess;
use AiBoost\V1\Core\Task\Handlers\PreviewAnalyse;
use AiBoost\V1\Core\Task\Handlers\PreviewPage;
use AiBoost\V1\Core\Task\Handlers\PreviewRobots;
use AiBoost\V1\Core\Task\Handlers\PreviewSitemap;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressPreviewSite;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

return new Organ(
    name: 'preview',
    tasks: [
        'preview.robots'    => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PreviewRobots(WordPressPreviewSite::of($container)))->answer($request)),
        'preview.sitemap'   => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PreviewSitemap(WordPressPreviewSite::of($container)))->answer($request)),
        'preview.page'      => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PreviewPage(WordPressPreviewSite::of($container)))->answer($request)),
        'preview.aiAccess'  => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PreviewAiAccess(WordPressPreviewSite::of($container)))->answer($request)),
        'preview.analyse'   => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PreviewAnalyse(WordPressPreviewSite::of($container)))->answer($request)),
        'preview.addresses' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PreviewAddresses(WordPressPreviewSite::of($container)))->answer($request)),
    ],
);
