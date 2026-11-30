<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Task\Handlers\FilesPutBack;
use AiBoost\V1\Core\Task\Handlers\FilesSetAside;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressSetAsideFilesInTheSiteRoot;
use AiBoost\V1\WordPress\WordPressSiteFiles;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

return new Organ(
    name: 'files',
    tasks: [
        'files.setAside' => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new FilesSetAside(
            $container->settingsStore(),
            $container->holdOpens(),
            new WordPressSetAsideFilesInTheSiteRoot(WordPressSiteFiles::siteRoot()),
            $container->errorLog(),
            static fn (array $published): array => $container->sitemapHolder()->publishedOnceTheFileIsAside($published)
        ))->answer($request)),
        'files.putBack' => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new FilesPutBack(
            $container->settingsStore(),
            new WordPressSetAsideFilesInTheSiteRoot(WordPressSiteFiles::siteRoot()),
            $container->errorLog()
        ))->answer($request)),
    ],
);
