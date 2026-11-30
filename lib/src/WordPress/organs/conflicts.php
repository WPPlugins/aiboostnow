<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Task\Handlers\ConflictsScan;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressOtherWritersReader;
use AiBoost\V1\WordPress\WordPressSetAsideFilesInTheSiteRoot;
use AiBoost\V1\WordPress\WordPressSiteFiles;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

return new Organ(
    name: 'conflicts',
    tasks: [
        'conflicts.scan' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new ConflictsScan(
            $container->settingsStore(),
            $container->holdOpens(),
            static fn (): array => WordPressOtherWritersReader::read(),
            new WordPressSetAsideFilesInTheSiteRoot(WordPressSiteFiles::siteRoot()),
            static fn (): array => $container->sitemapHolder()->stoodDown()
        ))->answer($request)),
    ],
);
