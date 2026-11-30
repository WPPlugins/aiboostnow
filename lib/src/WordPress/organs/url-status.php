<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Settings\ResetTarget;
use AiBoost\V1\Core\Task\Handlers\UrlStatusCancel;
use AiBoost\V1\Core\Task\Handlers\UrlStatusCheck;
use AiBoost\V1\Core\Task\Handlers\UrlStatusStart;
use AiBoost\V1\Core\Task\Handlers\UrlStatusStatus;
use AiBoost\V1\Core\Task\Handlers\UrlStatusStep;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressMenuItemPaths;
use AiBoost\V1\WordPress\WordPressServedSitemap;
use AiBoost\V1\WordPress\WordPressTask;
use AiBoost\V1\WordPress\WordPressUrlScans;

defined('ABSPATH') or die;

$siteRoot = static function (WordPressContainer $container): string {
    $pinned = trim($container->siteFiles()->pinnedBaseUrl());

    return $pinned !== '' ? $pinned : $container->request()->configuredSiteUrl();
};

return new Organ(
    name: 'url-status',
    tasks: [
        'urlstatus.check' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new UrlStatusCheck(
            $siteRoot($container)
        ))->answer($request)),
        'urlstatus.start' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new UrlStatusStart(
            new WordPressUrlScans($container->db),
            $container->request(),
            static fn (): iterable => WordPressServedSitemap::build($container->sitemapSource(), $container->settings()->settings(), $container->extensions(), $container->request())->eachAddress()
        ))->answer($request)),
        'urlstatus.step' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new UrlStatusStep(
            new WordPressUrlScans($container->db),
            $siteRoot($container),
            $container->siteFiles()
        ))->answer($request)),
        'urlstatus.status' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new UrlStatusStatus(
            new WordPressUrlScans($container->db),
            $container->request(),
            new WordPressMenuItemPaths()
        ))->answer($request)),
        'urlstatus.cancel' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new UrlStatusCancel(
            new WordPressUrlScans($container->db)
        ))->answer($request)),
    ],
    activate: static function (WordPressContainer $container): void {
        (new WordPressUrlScans($container->db))->createTable();
    },
    uninstall: static function (WordPressContainer $container): void {
        (new WordPressUrlScans($container->db))->dropTable();
    },
    reset: [
        ResetTarget::SCAN_HISTORY => static function (WordPressContainer $container): void {
            (new WordPressUrlScans($container->db))->empty();
        },
    ],
);
