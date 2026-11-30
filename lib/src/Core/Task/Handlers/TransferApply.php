<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Admin\SettingsWriter;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Settings\SettingsUnreadableException;
use AiBoost\V1\Core\Settings\SettingsWritePort;
use AiBoost\V1\Core\Task\GuardedKeys;
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\Transfer\BackupSections;
use AiBoost\V1\Core\Transfer\ConfigDiff;
use AiBoost\V1\Core\Transfer\ConfigFile;
use AiBoost\V1\Core\Transfer\ConfigPlan;
use AiBoost\V1\Core\Transfer\FromTheOtherCms;
use AiBoost\V1\Core\Transfer\ImportRecord;
use AiBoost\V1\Core\Transfer\ImportRecordsPort;
use AiBoost\V1\Core\Transfer\ImportReport;
use AiBoost\V1\Core\Transfer\TransferSite;

defined('ABSPATH') or die;

/** @phpstan-import-type HeldDiff from ConfigDiff */
final class TransferApply implements TaskHandler
{
    /** @phpstan-param \Closure():bool $holdOpens */
    public function __construct(
        private readonly SettingsStore $store,
        private readonly SettingsWritePort $write,
        private readonly ExtensionSlots $groups,
        private readonly ExtensionSlots $extensions,
        private readonly \Closure $holdOpens,
        private readonly ImportRecordsPort $records,
        private readonly string $version,
        private readonly TransferSite $site
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $mode = ImportReport::mode($request->posted);
        $plan = FromTheOtherCms::sort(ConfigFile::read((string) $request->posted->raw('file', ''), $this->groups), $this->site, $this->groups, $this->extensions);
        if ($plan->isRefused()) {
            return ['ok' => false, 'reason' => $plan->refusal];
        }

        try {
            $asRead = $this->store->readForUpdate();
        } catch (SettingsUnreadableException $e) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $diff = ImportReport::heldBack(ConfigDiff::classify($plan, $asRead->settings(), $mode), $this->holdOpens);

        if (GuardedKeys::mustRefuse(ConfigDiff::alters($diff), $request->asker)) {
            return ['ok' => false, 'reason' => Right::Code->refusal()];
        }

        $previews = BackupSections::preview($this->groups, $plan->groups, $mode);
        $written  = $diff['write'] === []
            ? []
            : (new SettingsWriter($this->write))->save($asRead, $diff['write'], array_keys($diff['write']));
        $handed   = BackupSections::handBackGroups($this->groups, $plan->groups, $mode);

        $sections = BackupSections::handBack($this->extensions, $plan->sections, $mode);
        $recorded = $this->keepRecord($request, $plan, $diff, $written, $mode, $handed['record']);

        return ['ok' => true, 'written' => $written] + $handed['answer'] + ['sectionsHandedBack' => $sections, 'recorded' => $recorded]
            + ImportReport::of($plan, $diff, $previews, $mode, $this->version);
    }

    /**
     * @phpstan-param HeldDiff $diff
     * @phpstan-param list<string> $written
     * @phpstan-param array<string,mixed> $sectionRecords
     */
    private function keepRecord(TaskRequest $request, ConfigPlan $plan, array $diff, array $written, string $mode, array $sectionRecords): bool
    {
        try {
            $this->records->add(ImportRecord::of($plan, $diff, $written, [
                'ranAt'       => $request->now()->format(\DateTimeInterface::ATOM),
                'userId'      => $request->asker->id(),
                'userName'    => $request->asker->name(),
                'thisVersion' => $this->version,
                'mode'        => $mode,
            ], $sectionRecords));
        } catch (\Throwable $e) {
            return false;
        }

        return true;
    }
}
