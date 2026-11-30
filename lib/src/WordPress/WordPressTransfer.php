<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Task\Handlers\TransferApply;
use AiBoost\V1\Core\Task\Handlers\TransferExport;
use AiBoost\V1\Core\Task\Handlers\TransferPreview;
use AiBoost\V1\Core\Task\Handlers\TransferRecord;
use AiBoost\V1\Core\Task\Handlers\TransferRecords;
use AiBoost\V1\Core\Task\TaskFields;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\Transfer\TransferSite;

defined('ABSPATH') or die;

final class WordPressTransfer
{
    public const APPLY = 'transfer.apply';

    public const CMS = 'wordpress';

    public const UNMARKED = 'joomla';

    public static function export(WordPressContainer $container): TransferExport
    {
        return new TransferExport($container->settingsStore(), $container->dockedGroupSlots(), $container->raiseAll(), $container->runningVersion(), self::site($container));
    }

    public static function preview(WordPressContainer $container): TransferPreview
    {
        return new TransferPreview($container->settingsStore(), $container->dockedGroupSlots(), $container->holdOpens(), $container->runningVersion(), self::site($container), $container->raiseAll());
    }

    public static function apply(WordPressContainer $container): TransferApply
    {
        return new TransferApply(
            $container->settingsStore(),
            $container->settingsWrite(),
            $container->dockedGroupSlots(),
            $container->raiseAll(),
            $container->holdOpens(),
            new WordPressImportRecords($container->db),
            $container->runningVersion(),
            self::site($container)
        );
    }

    private static function site(WordPressContainer $container): TransferSite
    {
        return new TransferSite(
            self::CMS,
            [self::CMS => WordPressHostFacts::CMS_NAME, self::UNMARKED => 'Joomla'],
            self::UNMARKED,
            new WordPressPickerSource($container->db)
        );
    }

    public static function records(WordPressContainer $container): TransferRecords
    {
        return new TransferRecords(new WordPressImportRecords($container->db));
    }

    public static function record(WordPressContainer $container): TransferRecord
    {
        return new TransferRecord(new WordPressImportRecords($container->db));
    }

    /** @phpstan-return array<string,mixed> */
    public static function fromCli(WordPressContainer $container, string $json, string $mode): array
    {
        return self::apply($container)->answer(new TaskRequest(
            self::APPLY,
            'POST',
            TaskFields::fromArray([]),
            TaskFields::fromArray(['file' => $json, 'mode' => $mode]),
            new WordPressCliAsker(),
            static fn (): \DateTimeImmutable => new \DateTimeImmutable('now', new \DateTimeZone('UTC'))
        ));
    }
}
