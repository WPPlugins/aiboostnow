<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Settings\SettingsStore;

defined('ABSPATH') or die;

final class WordPressTables
{
    public const SETTINGS = SettingsStore::TABLE;

    public const ERROR_LOG = '#__aiboost_error_log';

    public function __construct(private readonly \wpdb $db)
    {
    }

    public static function name(\wpdb $db, string $table): string
    {
        return str_replace('#__', $db->prefix, $table);
    }

    public function create(): void
    {
        $collate = $this->db->get_charset_collate();

        self::run($this->db, 'CREATE TABLE IF NOT EXISTS `' . self::name($this->db, self::SETTINGS) . '` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(64) NOT NULL,
  `settings_json` LONGTEXT NULL,
  `modified` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_aiboost_setting_key` (`setting_key`)
) ' . $collate);

        self::run($this->db, 'CREATE TABLE IF NOT EXISTS `' . self::name($this->db, self::ERROR_LOG) . '` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at` DATETIME NOT NULL,
  `severity` VARCHAR(16) NOT NULL DEFAULT \'info\',
  `source` VARCHAR(100) NOT NULL DEFAULT \'\',
  `message` VARCHAR(1000) NOT NULL,
  `context_json` MEDIUMTEXT NULL,
  `request_id` VARCHAR(32) NOT NULL DEFAULT \'\',
  PRIMARY KEY (`id`),
  KEY `idx_aiboost_errlog_created_at` (`created_at`),
  KEY `idx_aiboost_errlog_severity` (`severity`)
) ' . $collate);
    }

    public function dropLogs(): void
    {
        self::run($this->db, 'DROP TABLE IF EXISTS `' . self::name($this->db, self::ERROR_LOG) . '`');
    }

    public function exists(string $table): bool
    {
        $name = self::name($this->db, $table);

        return $this->db->get_var($this->db->prepare('SHOW TABLES LIKE %s', $this->db->esc_like($name))) === $name;
    }

    public static function run(\wpdb $db, string $sql): void
    {
        if ($db->query($sql) === false) {
            throw new \RuntimeException('AI Boost could not write its table: ' . esc_html($db->last_error));
        }
    }
}
