<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Settings\ResetTarget;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressImportRecords;
use AiBoost\V1\WordPress\WordPressTask;
use AiBoost\V1\WordPress\WordPressTransfer;

defined('ABSPATH') or die;

return new Organ(
    name: 'transfer',
    activate: static function (WordPressContainer $container): void {
        (new WordPressImportRecords($container->db))->createTable();
    },
    reset: [
        ResetTarget::IMPORT_RECORDS => static function (WordPressContainer $container): void {
            (new WordPressImportRecords($container->db))->empty();
        },
    ],
    tasks: [
        'transfer.export'  => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => WordPressTransfer::export($container)->answer($request)),
        'transfer.preview' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => WordPressTransfer::preview($container)->answer($request)),
        'transfer.apply'   => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => WordPressTransfer::apply($container)->answer($request)),
        'transfer.records' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => WordPressTransfer::records($container)->answer($request)),
        'transfer.record'  => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => WordPressTransfer::record($container)->answer($request)),
    ],
);
