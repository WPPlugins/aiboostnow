<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class SettingsStore
{
    public const TABLE   = '#__aiboost_settings';
    public const ROW_KEY = 'main';

    public function __construct(
        private readonly SettingsSourcePort $source,
        private readonly SettingsDefaults $defaults
    ) {
    }

    public function read(): SettingsRead
    {
        $read = $this->readRaw();

        if ($read->isUnreadable()) {
            return $read;
        }

        return SettingsRead::withDefaults($read, $this->defaults->apply(self::migrate($read->settings())));
    }

    public function readMigratedWithoutDefaults(): SettingsRead
    {
        $read = $this->readRaw();

        if ($read->isUnreadable()) {
            return $read;
        }

        return SettingsRead::withDefaults($read, self::migrate($read->settings()));
    }

    public function readRaw(): SettingsRead
    {
        try {
            $json = $this->source->readRawJson();
        } catch (\Throwable $e) {
            return SettingsRead::unreadable($e->getMessage());
        }

        return self::decode($json);
    }

    /**
     * @return array<string,mixed>
     * @throws SettingsUnreadableException
     */
    public function readForWrite(): array
    {
        return $this->readForUpdate()->settings();
    }

    public function readForUpdate(): StoredSettings
    {
        try {
            $json = $this->source->readRawJson();
        } catch (\Throwable $e) {
            throw new SettingsUnreadableException($e->getMessage());
        }

        $read = self::decode($json);
        if ($read->isUnreadable()) {
            throw new SettingsUnreadableException($read->detail());
        }

        return new StoredSettings($json, self::migrate($read->settings()));
    }

    private static function decode(string $json): SettingsRead
    {
        if ($json === '') {
            return SettingsRead::notStored();
        }

        $decoded = json_decode($json, true);
        if (!\is_array($decoded)) {
            return SettingsRead::unreadable('the stored settings are not valid JSON');
        }

        return SettingsRead::ok(RetiredTemplateKeyPolicy::apply($decoded));
    }

    /**
     * @phpstan-param  array<string,mixed> $settings
     * @phpstan-return array<string,mixed>
     */
    private static function migrate(array $settings): array
    {
        return AiSearchSwitchOnPolicy::apply(RetiredTemplateKeyPolicy::apply(DroppedDefaultPolicy::apply($settings)));
    }
}
