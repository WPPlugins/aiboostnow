<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Admin\Screens;
use AiBoost\V1\Core\Admin\SettingsWriter;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Settings\SettingsUnreadableException;
use AiBoost\V1\Core\Settings\SettingsWritePort;
use AiBoost\V1\Core\Task\GuardedKeys;
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class SettingsSave implements TaskHandler
{
    /** @phpstan-param \Closure():bool $holdOpens */
    public function __construct(
        private readonly SettingsStore $store,
        private readonly SettingsWritePort $write,
        private readonly \Closure $holdOpens
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $screen = $request->posted->cmd('screen');
        if (!Screens::isDrawn($screen)) {
            return ['ok' => false, 'reason' => 'screen'];
        }

        $owned     = Screens::ownedKeys($screen);
        $submitted = $request->posted->array('ab');

        if (GuardedKeys::mustRefuse($submitted, $request->asker)) {
            return ['ok' => false, 'reason' => Right::Code->refusal()];
        }
        if (GuardedKeys::heldBy($submitted)) {
            return ['ok' => false, 'reason' => 'screen'];
        }

        $writer = new SettingsWriter($this->write);

        $heldBack = Hold::heldBack(
            array_intersect_key($submitted, array_flip($owned)),
            $this->store->read()->settings(),
            $this->holdOpens
        );
        $submitted = array_diff_key($submitted, array_flip($heldBack));

        try {
            $written = $writer->save($this->store->readForUpdate(), $submitted, $owned);
            $after   = $this->store->readForWrite();
        } catch (SettingsUnreadableException $e) {
            return ['ok' => false, 'reason' => 'unreadable'];
        } catch (\RuntimeException $e) {
            return ['ok' => false, 'reason' => 'write'];
        }

        $values = [];
        foreach ($written as $key) {
            $values[$key] = (string) ($after[$key] ?? '');
        }

        return ['ok' => true, 'written' => $written, 'owned' => $owned, 'values' => $values, 'heldBack' => $heldBack];
    }
}
