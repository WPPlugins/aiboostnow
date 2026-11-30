<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Admin\DebugHostPort;
use AiBoost\V1\Core\Admin\SettingsWriter;
use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Served\RobotsPublisher;
use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Settings\SettingsUnreadableException;
use AiBoost\V1\Core\Settings\SettingsWritePort;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class DebugFlags implements TaskHandler
{
    public const OWNED_KEYS = [
        LogPolicy::KEY_ENABLED,
        MasterSwitch::KEY,
        self::KEY_HIDE_COMMENTS,
    ];

    public const KEY_HIDE_COMMENTS = 'hide_comments';

    public const KEY_ROBOTS_WHEN_EMPTY = 'robots_when_empty';

    public const NO_FILE_CHOICE = 'no-file';

    /**
     * @phpstan-param \Closure():bool $holdOpens
     * @phpstan-param \Closure(array<string,mixed>):RobotsPublisher $publisherFor the publisher that writes robots.txt from the settings the site publishes with
     */
    public function __construct(
        private readonly SettingsStore $store,
        private readonly SettingsWritePort $write,
        private readonly RobotsPublisher $robots,
        private readonly HealthLastRun $lastRun,
        private readonly \Closure $holdOpens,
        private readonly \Closure $publisherFor,
        private readonly DebugHostPort $host
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $input     = $request->posted;
        $submitted = [];
        $owned     = [];

        foreach (self::OWNED_KEYS as $key) {
            if ($input->exists($key)) {
                $submitted[$key] = $input->int($key, 1) === 1 ? '1' : '0';
                $owned[]         = $key;
            }
        }

        if ($owned === []) {
            return ['ok' => false, 'reason' => 'screen'];
        }

        $robots    = $this->robots;
        $before    = null;
        $whenEmpty = $input->string(self::KEY_ROBOTS_WHEN_EMPTY);
        if ($whenEmpty !== '' && ($submitted[MasterSwitch::KEY] ?? '') === '1') {
            $whenEmpty = $this->robotsWhenEmptyChoices()[$whenEmpty] ?? '';
            if (!\in_array($whenEmpty, RobotsPublisher::CHOICES, true)) {
                return ['ok' => false, 'reason' => 'screen'];
            }
            if ($robots->silenceEmptiesIt()) {
                $before = $robots->settleEmptiedFile($whenEmpty);
                if ($before === null) {
                    return ['ok' => false, 'reason' => 'write'];
                }
            }
        }

        try {
            $written = $robots->putBackUnlessSaved(
                $before,
                function () use ($submitted, $owned): array {
                    $asRead = $this->store->readForUpdate();

                    return (new SettingsWriter($this->write))->save($asRead, $submitted, $owned);
                }
            );
        } catch (SettingsUnreadableException $e) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        if ($written === []) {
            return ['ok' => false, 'reason' => 'write'];
        }

        $this->lastRun->forget();

        $robotsNow = $this->robotsFollowTheSwitch($written);

        $values = [];

        try {
            $after = $this->store->readForWrite();
            foreach ($written as $key) {
                $values[$key] = (string) ($after[$key] ?? '');
            }
        } catch (SettingsUnreadableException $e) {
            $values = [];
        }

        return ['ok' => true, 'written' => $written, 'owned' => $owned, 'values' => $values, 'robots' => $robotsNow];
    }

    /** @phpstan-return array<string,string> what the screen sends for robots_when_empty => Core's choice */
    private function robotsWhenEmptyChoices(): array
    {
        return [
            self::NO_FILE_CHOICE               => RobotsPublisher::NO_FILE,
            $this->host->shippedRobotsChoice() => RobotsPublisher::COPY_DIST,
        ];
    }

    /** @phpstan-param list<string> $written */
    private function robotsFollowTheSwitch(array $written): ?bool
    {
        if (!\in_array(MasterSwitch::KEY, $written, true)) {
            return null;
        }

        try {
            $read = $this->store->read();
            if ($read->isUnreadable()) {
                return null;
            }

            $published = Hold::published($read->settings(), $this->holdOpens);

            return ($this->publisherFor)($published)->followTheSwitch($written, $published)?->isSettled();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
