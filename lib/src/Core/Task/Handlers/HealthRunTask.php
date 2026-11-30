<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Health\Conflicts;
use AiBoost\V1\Core\Health\ExtensionFindingsPort;
use AiBoost\V1\Core\Health\ExtensionHealthRows;
use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Health\HealthRow;
use AiBoost\V1\Core\Health\HealthRows;
use AiBoost\V1\Core\Health\HealthRun;
use AiBoost\V1\Core\Health\HealthSite;
use AiBoost\V1\Core\Health\HealthTree;
use AiBoost\V1\Core\Health\HealthTrees;
use AiBoost\V1\Core\Health\TrackingIdsPort;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Hold\HoldSource;
use AiBoost\V1\Core\Served\FileSetAside;
use AiBoost\V1\Core\Served\SetAsideFilesPort;
use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class HealthRunTask implements TaskHandler
{
    private const TIMEOUT = 6.0;

    public function __construct(
        private readonly SettingsStore $store,
        private readonly ?HoldSource $hold,
        private readonly HealthLastRun $lastRun,
        private readonly SetAsideFilesPort $files,
        private readonly HealthSite $site
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $read = $this->store->read();
        if ($read->isUnreadable()) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $now      = $request->now()->format(\DateTimeInterface::ATOM);
        $hold     = $this->hold;
        $settings = Hold::published($read->settings(), static fn (): bool => $hold?->opens() ?? false);
        $standing = $hold?->standing($now);
        $slots    = ($this->site->slots)($settings);

        $rows = HealthRun::run(
            $this->site->root,
            $settings,
            self::TIMEOUT,
            $this->site->language,
            HealthTrees::switchedOn($settings, HealthTree::READS_AN_ARTICLE) ? ($this->site->articleWithCopy)($settings, $slots) : '',
            $this->site->robotsWritable,
            new ExtensionHealthRows(($this->site->targets)(), $slots->refusals(), $slots->ports(ExtensionFindingsPort::class)),
            $standing,
            reach: ($this->site->reach)($settings),
            forcesHttps: $this->site->forcesHttps,
            trackingIds: array_values($slots->ports(TrackingIdsPort::class)),
            heldByFiles: FileSetAside::heldIn($this->files),
            namedWriters: Conflicts::namesByArtefact(($this->site->writing)())
        );

        $kept = $this->lastRun->keep(
            array_map(static fn (HealthRow $r): array => $r->toArray(), $rows),
            $now
        );

        return [
            'ok'        => true,
            'rows'      => $kept['rows'],
            'ranAt'     => $kept['ranAt'],
            'badge'     => HealthRows::badge($rows),
            'masterOff' => MasterSwitch::isSilent($settings),
            'hideComments' => (string) ($settings['hide_comments'] ?? '') === '1',
        ];
    }
}
