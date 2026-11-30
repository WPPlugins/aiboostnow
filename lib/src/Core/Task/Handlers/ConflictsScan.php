<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Health\Conflicts;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Served\FileSetAside;
use AiBoost\V1\Core\Served\SetAsideFilesPort;
use AiBoost\V1\Core\Settings\OutputGroups;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class ConflictsScan implements TaskHandler
{
    /**
     * @phpstan-param \Closure():bool $holdOpens
     * @phpstan-param \Closure():(array<string,list<string>>|null) $writing artefact => the other writers active on this site, null when they cannot be read
     * @phpstan-param \Closure():array<string,string> $stoodDown artefact => the name key of the writer whose own setting stands AI Boost's down
     */
    public function __construct(
        private readonly SettingsStore $store,
        private readonly \Closure $holdOpens,
        private readonly \Closure $writing,
        private readonly SetAsideFilesPort $files,
        private readonly \Closure $stoodDown
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $read = $this->store->read();
        if ($read->isUnreadable()) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $writing = ($this->writing)();
        if ($writing === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $contested = Conflicts::contestedByArtefact($writing);
        $writers   = array_column($contested, 'nameKey', 'artefact');
        $stoodDown = ($this->stoodDown)();
        $groups    = OutputGroups::all();

        $rows = [];
        foreach (OutputGroups::rows(Hold::published($read->settings(), $this->holdOpens), $contested) as $row) {
            $artefact = $groups[$row['group']]['artefact'];
            $address  = FileSetAside::addressOf($artefact);
            $rows[]   = $row + [
                'writerKey'   => $row['contestedBy'] ? (string) ($writers[$artefact] ?? '') : '',
                'file'        => $address !== '' && $this->files->isFile($address) ? $address : '',
                'copy'        => $address !== '' ? (string) FileSetAside::newestCopy($this->files, $address) : '',
                'stoodDownBy' => (string) ($stoodDown[$artefact] ?? ''),
            ];
        }

        return ['ok' => true, 'rows' => $rows];
    }
}
