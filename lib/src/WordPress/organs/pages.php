<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Host\HostFacts;
use AiBoost\V1\Core\Page\KeptOutPagesPort;
use AiBoost\V1\Core\Page\PageGroupsPort;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Task\Handlers\IndexingScan;
use AiBoost\V1\Core\Task\Handlers\PagesApplyRule;
use AiBoost\V1\Core\Task\Handlers\PagesIndexing;
use AiBoost\V1\Core\Task\Handlers\PagesInventory;
use AiBoost\V1\Core\Task\Handlers\PagesReach;
use AiBoost\V1\Core\Task\Handlers\PagesSitemap;
use AiBoost\V1\Core\Task\Handlers\PagesTable;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressIndexingPages;
use AiBoost\V1\WordPress\WordPressPageGroups;
use AiBoost\V1\WordPress\WordPressPageRobots;
use AiBoost\V1\WordPress\WordPressServedSitemap;
use AiBoost\V1\WordPress\WordPressSiteRobots;
use AiBoost\V1\WordPress\WordPressTask;
use AiBoost\V1\WordPress\WordPressUrlScans;

defined('ABSPATH') or die;

$table = static fn (WordPressContainer $container): PagesTable => new PagesTable(
    $container->settingsStore(),
    $container->settingsWrite(),
    $container->holdOpens(),
    new WordPressPageRobots(),
    new WordPressUrlScans($container->db),
    static fn (array $settings): Sitemap => WordPressServedSitemap::build(
        $container->sitemapSource(),
        $settings,
        $container->extensionsFor($settings),
        $container->request()
    ),
    static fn (array $settings): array => $container->advancedSeoOf($settings),
    new WordPressSiteRobots(),
    $container->request(),
    static fn (array $published): array => $container->sitemapHolder()->published($published)
);

return new Organ(
    name: 'pages',
    tasks: [
        'pages.inventory' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PagesInventory($table($container)))->answer($request)),
        'pages.indexing'  => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new PagesIndexing($table($container)))->answer($request)),
        'pages.sitemap'   => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new PagesSitemap($table($container)))->answer($request)),
        'pages.reach'     => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PagesReach($table($container)))->answer($request)),
        'pages.applyRule' => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new PagesApplyRule($table($container)))->answer($request)),
        'indexing.scan'   => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new IndexingScan(
            $container->settingsStore(),
            $container->holdOpens(),
            new WordPressIndexingPages($container->sitemapSource(), $container->request()->basePath()),
            static fn (): PageGroupsPort => new WordPressPageGroups(),
            new WordPressSiteRobots(),
            static fn (array $settings): array => $container->advancedSeoOf($settings),
            $container->request(),
            HostFacts::traits(),
            static fn (array $settings): array => array_values($container->extensionsFor($settings)->ports(KeptOutPagesPort::class))
        ))->answer($request)),
    ],
);
