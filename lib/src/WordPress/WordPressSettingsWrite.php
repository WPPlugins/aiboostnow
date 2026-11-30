<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Settings\SettingsWritePort;

defined('ABSPATH') or die;

final class WordPressSettingsWrite implements SettingsWritePort
{
    public const SAVED = 'aiboost_settings_saved';

    public function __construct(private readonly \wpdb $db)
    {
    }

    public function writeIfUnmoved(string $expectedJson, string $json): bool
    {
        $written = $this->write($expectedJson, $json);
        if ($written) {
            do_action(self::SAVED);
        }

        return $written;
    }

    private function write(string $expectedJson, string $json): bool
    {
        if ($expectedJson !== '') {
            return $this->changed(
                'UPDATE `' . $this->table() . '` SET `settings_json` = %s, `modified` = %s'
                . ' WHERE `setting_key` = %s AND CAST(`settings_json` AS BINARY) = CAST(%s AS BINARY)',
                [$json, gmdate('Y-m-d H:i:s'), SettingsStore::ROW_KEY, $expectedJson]
            );
        }

        return $this->changed(
            'UPDATE `' . $this->table() . '` SET `settings_json` = %s, `modified` = %s'
            . " WHERE `setting_key` = %s AND (`settings_json` IS NULL OR `settings_json` = '')",
            [$json, gmdate('Y-m-d H:i:s'), SettingsStore::ROW_KEY]
        ) || $this->insert($json);
    }

    /** @phpstan-param list<string> $args */
    private function changed(string $sql, array $args): bool
    {
        $done = $this->db->query($this->db->prepare($sql, ...$args));
        if ($done === false) {
            throw new \RuntimeException('the settings table could not be written: ' . esc_html($this->db->last_error));
        }

        return (int) $done > 0;
    }

    private function insert(string $json): bool
    {
        $done = $this->db->query($this->db->prepare(
            'INSERT INTO `' . $this->table() . '` (`setting_key`, `settings_json`, `modified`) VALUES (%s, %s, %s)',
            SettingsStore::ROW_KEY,
            $json,
            gmdate('Y-m-d H:i:s')
        ));
        if ($done !== false) {
            return true;
        }
        if (!(new WordPressSettingsRow($this->db, SettingsStore::ROW_KEY))->exists()) {
            throw new \RuntimeException('the settings table could not be written: ' . esc_html($this->db->last_error));
        }

        return false;
    }

    private function table(): string
    {
        return WordPressTables::name($this->db, WordPressTables::SETTINGS);
    }
}
