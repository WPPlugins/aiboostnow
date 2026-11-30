<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Served\RobotsPublisher;
use AiBoost\V1\Core\Task\Handlers\DebugBundle;
use AiBoost\V1\Core\Task\Handlers\DebugClear;
use AiBoost\V1\Core\Task\Handlers\DebugEvents;
use AiBoost\V1\Core\Task\Handlers\DebugFlags;
use AiBoost\V1\Core\Task\Handlers\DebugInfo;
use AiBoost\V1\Core\Task\Handlers\DebugRobots;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressDebugHost;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

$host    = static fn (WordPressContainer $container): WordPressDebugHost => new WordPressDebugHost($container, [
    'SERVER_SOFTWARE' => isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : '',
]);
$robots  = static fn (WordPressContainer $container, ?array $published = null): RobotsPublisher => $container->robotsPublisher();
$lastRun = static fn (WordPressContainer $container): HealthLastRun => new HealthLastRun($container->row(HealthLastRun::ROW_KEY));

return new Organ(
    name: 'debug',
    tasks: [
        'debug.info' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new DebugInfo(
            $container->settingsStore(),
            $container->errorLog(),
            $host($container)
        ))->answer($request)),
        'debug.events' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new DebugEvents(
            $container->errorLog()
        ))->answer($request)),
        'debug.robots' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new DebugRobots(
            $robots($container),
            $host($container)
        ))->answer($request)),
        'debug.flags' => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new DebugFlags(
            $container->settingsStore(),
            $container->settingsWrite(),
            $robots($container),
            $lastRun($container),
            $container->holdOpens(),
            static fn (array $published): RobotsPublisher => $robots($container, $published),
            $host($container)
        ))->answer($request)),
        'debug.clear' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new DebugClear(
            $container->errorLog()
        ))->answer($request)),
        'debug.bundle' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new DebugBundle(
            $container->settingsStore(),
            $container->errorLog(),
            $host($container),
            $lastRun($container)
        ))->answer($request)),
    ],
);
