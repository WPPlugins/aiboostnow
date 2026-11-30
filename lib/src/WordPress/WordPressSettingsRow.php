<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Health\HealthLastRunPort;
use AiBoost\V1\Core\Hold\HoldRowPort;
use AiBoost\V1\Core\Http\RecordedSiteAddressPort;

defined('ABSPATH') or die;

final class WordPressSettingsRow implements HealthLastRunPort, HoldRowPort, RecordedSiteAddressPort
{
    public function __construct(
        private readonly \wpdb $db,
        private readonly string $key
    ) {
    }

    public function readRawJson(): string
    {
        $value = $this->db->get_var($this->db->prepare(
            'SELECT `settings_json` FROM `' . $this->table() . '` WHERE `setting_key` = %s',
            $this->key
        ));
        $this->refuseAFailedRead();

        return (string) $value;
    }

    public function writeRawJson(string $json): void
    {
        $now     = gmdate('Y-m-d H:i:s');
        $updated = $this->db->query($this->db->prepare(
            'UPDATE `' . $this->table() . '` SET `settings_json` = %s, `modified` = %s WHERE `setting_key` = %s',
            $json,
            $now,
            $this->key
        ));
        $this->refuseAFailedWrite($updated);
        if ((int) $updated > 0 || $this->exists()) {
            return;
        }
        $this->refuseAFailedWrite($this->db->query($this->db->prepare(
            'INSERT INTO `' . $this->table() . '` (`setting_key`, `settings_json`, `modified`) VALUES (%s, %s, %s)',
            $this->key,
            $json,
            $now
        )));
    }

    public function exists(): bool
    {
        $count = $this->db->get_var($this->db->prepare(
            'SELECT COUNT(*) FROM `' . $this->table() . '` WHERE `setting_key` = %s',
            $this->key
        ));
        $this->refuseAFailedRead();

        return (int) $count > 0;
    }

    public function delete(): void
    {
        $this->refuseAFailedWrite($this->db->query($this->db->prepare(
            'DELETE FROM `' . $this->table() . '` WHERE `setting_key` = %s',
            $this->key
        )));
    }

    private function refuseAFailedRead(): void
    {
        if ($this->db->last_error !== '') {
            throw new \RuntimeException('the settings table could not be read: ' . esc_html($this->db->last_error));
        }
    }

    private function refuseAFailedWrite(int|bool $done): void
    {
        if ($done === false) {
            throw new \RuntimeException('the settings table could not be written: ' . esc_html($this->db->last_error));
        }
    }

    private function table(): string
    {
        return WordPressTables::name($this->db, WordPressTables::SETTINGS);
    }
}
