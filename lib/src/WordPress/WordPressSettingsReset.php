<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Settings\KeysThisBuildDoesNotKnow;
use AiBoost\V1\Core\Settings\ResetScope;
use AiBoost\V1\Core\Settings\ResetTarget;
use AiBoost\V1\Core\Settings\SettingsResetPort;
use AiBoost\V1\Core\Settings\SettingsRowsTree;
use AiBoost\V1\Core\Settings\SettingsStore;

defined('ABSPATH') or die;

final class WordPressSettingsReset implements SettingsResetPort
{
    /** @phpstan-param array<string,list<\Closure():void>> $organs reset target => what each organ that holds it clears */
    public function __construct(private readonly \wpdb $db, private readonly array $organs)
    {
    }

    public function deleteRow(ResetScope $scope): void
    {
        foreach ($scope->clears() as $target) {
            match ($target) {
                ResetTarget::SETTINGS_MAIN       => $this->row(SettingsStore::ROW_KEY)->delete(),
                ResetTarget::SETTINGS_HEALTH_RUN => $this->row(HealthLastRun::ROW_KEY)->delete(),
                ResetTarget::LOG_ERRORS          => $this->emptyErrorLog(),
                default                          => $this->deleteRowsATreeNames($target),
            };
            foreach ($this->organs[$target] ?? [] as $clear) {
                $clear();
            }
        }
        do_action(WordPressSettingsWrite::SAVED);
    }

    public function leftByTheReset(array $before): array
    {
        return KeysThisBuildDoesNotKnow::in($before);
    }

    public function rowExists(): bool
    {
        return $this->row(SettingsStore::ROW_KEY)->exists();
    }

    private function deleteRowsATreeNames(string $target): void
    {
        foreach (BuiltTrees::answering(SettingsRowsTree::class) as $tree) {
            foreach ($tree->settingsRows()[$target] ?? [] as $key) {
                $this->row($key)->delete();
            }
        }
    }

    private function emptyErrorLog(): void
    {
        if ($this->db->query('DELETE FROM `' . WordPressTables::name($this->db, WordPressTables::ERROR_LOG) . '` WHERE 1 = 1') === false) {
            throw new \RuntimeException('the error log could not be emptied: ' . esc_html($this->db->last_error));
        }
    }

    private function row(string $key): WordPressSettingsRow
    {
        return new WordPressSettingsRow($this->db, $key);
    }
}
