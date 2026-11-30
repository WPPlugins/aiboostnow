<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Task\Handlers\SettingsSave;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

return new Organ(
    name: 'screens',
    tasks: [
        'settings.save' => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new SettingsSave(
            $container->settingsStore(),
            $container->settingsWrite(),
            $container->holdOpens()
        ))->answer($request)),
    ],
);
