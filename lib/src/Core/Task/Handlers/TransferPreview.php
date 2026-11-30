<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Settings\SettingsRead;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\Transfer\BackupSections;
use AiBoost\V1\Core\Transfer\ConfigDiff;
use AiBoost\V1\Core\Transfer\ConfigFile;
use AiBoost\V1\Core\Transfer\FromTheOtherCms;
use AiBoost\V1\Core\Transfer\ImportReport;
use AiBoost\V1\Core\Transfer\TransferSite;

defined('ABSPATH') or die;

final class TransferPreview implements TaskHandler
{
    /** @phpstan-param \Closure():bool $holdOpens */
    public function __construct(
        private readonly SettingsStore $store,
        private readonly ExtensionSlots $groups,
        private readonly \Closure $holdOpens,
        private readonly string $version,
        private readonly TransferSite $site,
        private readonly ExtensionSlots $extensions
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $mode = ImportReport::mode($request->posted);
        $plan = FromTheOtherCms::sort(ConfigFile::read((string) $request->posted->raw('file', ''), $this->groups), $this->site, $this->groups, $this->extensions);
        if ($plan->isRefused()) {
            return ['ok' => false, 'reason' => $plan->refusal];
        }

        $read = $this->store->readMigratedWithoutDefaults();
        if ($read->state() === SettingsRead::UNREADABLE) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        return ['ok' => true] + ImportReport::of(
            $plan,
            ImportReport::heldBack(ConfigDiff::classify($plan, $read->settings(), $mode), $this->holdOpens),
            BackupSections::preview($this->groups, $plan->groups, $mode),
            $mode,
            $this->version
        );
    }
}
