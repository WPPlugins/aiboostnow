<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Extensions\BuiltTrees;

defined('ABSPATH') or die;

final class SettingsReset
{
    public function __construct(
        private readonly SettingsStore $store,
        private readonly SettingsResetPort $port,
        private readonly SettingsWritePort $writer
    ) {
    }

    /**
     * @throws SettingsUnreadableException   the stored blob could not be read, so
     * @throws SettingsResetFailedException  the delete ran and the row is still there
     */
    public function reset(ResetScope $scope): void
    {
        $before = $this->store->readRaw();
        if ($before->isUnreadable()) {
            throw new SettingsUnreadableException($before->detail());
        }

        $this->port->deleteRow($scope);

        if ($this->port->rowExists()) {
            throw new SettingsResetFailedException('the settings row is still present after the reset');
        }

        $left = $this->port->leftByTheReset($before->settings()) + $this->carried($scope, $before->settings());
        if ($left !== []) {
            (new SettingsUpdate($this->writer))->apply(new StoredSettings('', []), $left);
        }
    }

    /**
     * @phpstan-param array<string,mixed> $before
     * @phpstan-return array<string,string>
     */
    private function carried(ResetScope $scope, array $before): array
    {
        $carried = [];
        foreach (BuiltTrees::answering(ResetTree::class) as $tree) {
            foreach ($tree->carriedThroughReset() as $kept => $switch) {
                $raw = $before[$switch] ?? '';
                if (!\in_array($kept, $scope->clears(), true) && (\is_string($raw) || \is_int($raw) ? (string) $raw : '') === '1') {
                    $carried[$switch] = '1';
                }
            }
        }

        return $carried;
    }
}
