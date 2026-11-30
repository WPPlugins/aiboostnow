<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Admin\AdminBootstrap;
use AiBoost\V1\Core\Admin\SettingsWriter;
use AiBoost\V1\Core\Extensions\ExtensionCatalogue;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Settings\SettingsUnreadableException;
use AiBoost\V1\Core\Settings\SettingsWritePort;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class ExtensionsSave implements TaskHandler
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
        $submitted = [];
        foreach (ExtensionCatalogue::settingKeys() as $key) {
            if ($request->fields->exists($key)) {
                $submitted[$key] = $request->fields->int($key) === 1 ? '1' : '0';
            }
        }
        foreach (ExtensionCatalogue::allOptionKeys() as $key) {
            if ($request->fields->exists($key)) {
                $raw             = $request->fields->raw($key, '');
                $submitted[$key] = is_scalar($raw) ? (string) $raw : '';
            }
        }
        if ($submitted === []) {
            return ['ok' => false, 'reason' => 'screen'];
        }

        try {
            $asRead = $this->store->readForUpdate();
        } catch (SettingsUnreadableException $e) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $heldBack  = Hold::heldBack($submitted, $asRead->settings(), $this->holdOpens);
        $submitted = array_diff_key($submitted, array_flip($heldBack));
        $written   = $submitted === []
            ? []
            : (new SettingsWriter($this->write))->save($asRead, $submitted, array_keys($submitted));

        return [
            'ok'         => true,
            'written'    => $written,
            'heldBack'   => $heldBack,
            'extensions' => AdminBootstrap::extensions($this->store->readForWrite(), ($this->holdOpens)()),
        ];
    }
}
