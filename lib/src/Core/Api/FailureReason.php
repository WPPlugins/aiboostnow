<?php

/**
 * @package     AiBoost\V1\Lib
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Api;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Extensions\ExtensionCatalogue;

defined('ABSPATH') or die;

final class FailureReason
{
    private const READS = [
        'conflicts.scan',
        'debug.bundle',
        'debug.events',
        'debug.info',
        'debug.robots',
        'health.run',
        'help.page',
        'indexing.scan',
        'pages.inventory',
        'pages.reach',
        'picker.search',
        'picker.titles',
        'preview.addresses',
        'preview.aiaccess',
        'preview.analyse',
        'preview.page',
        'preview.robots',
        'preview.sitemap',
        'transfer.export',
        'transfer.preview',
        'transfer.record',
        'transfer.records',
        'urlstatus.check',
        'urlstatus.status',
    ];

    private const WRITES = [
        'debug.clear',
        'debug.flags',
        'fields.ensure',
        'files.putback',
        'files.setaside',
        'pages.applyrule',
        'pages.indexing',
        'pages.sitemap',
        'reset.all',
        'settings.save',
        'transfer.apply',
        'urlstatus.cancel',
        'urlstatus.start',
        'urlstatus.step',
    ];

    private const ON_A_READ = [
        'write'     => 'read',
        'forbidden' => 'forbidden-read',
    ];

    /** @phpstan-return list<string> the admin tasks that only read, Core's, each tree's and each extension's */
    public static function reads(): array
    {
        $trees = array_map(static fn (TasksTree $tree): array => $tree->readTasks(), BuiltTrees::answering(TasksTree::class));

        return array_values(array_unique([...self::READS, ...array_merge(...$trees), ...ExtensionCatalogue::tasksThatOnlyRead()]));
    }

    /** @phpstan-return list<string> the admin tasks that may write, Core's, each tree's and each extension's */
    public static function writes(): array
    {
        $trees = array_map(static fn (TasksTree $tree): array => $tree->writeTasks(), BuiltTrees::answering(TasksTree::class));

        return array_values(array_unique([...self::WRITES, ...array_merge(...$trees), ...ExtensionCatalogue::tasksThatMayWrite()]));
    }

    public static function forTask(string $task, string $reason): string
    {
        if (!\in_array(strtolower($task), self::reads(), true)) {
            return $reason;
        }

        return self::ON_A_READ[$reason] ?? $reason;
    }
}
