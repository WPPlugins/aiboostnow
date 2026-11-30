<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Task\Handlers\PickerSearch;
use AiBoost\V1\Core\Task\Handlers\PickerTitles;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressPickerSource;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

return new Organ(
    name: 'picker',
    tasks: [
        'picker.search' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PickerSearch(new WordPressPickerSource($container->db, $container->text())))->answer($request)),
        'picker.titles' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new PickerTitles(new WordPressPickerSource($container->db, $container->text())))->answer($request)),
    ],
);
