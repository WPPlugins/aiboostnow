<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Transfer\ImportRecord;
use AiBoost\V1\Core\Transfer\ImportRecordsPort;

defined('ABSPATH') or die;

final class WordPressImportRecords implements ImportRecordsPort
{
    public const TABLE = '#__aiboost_import_records';

    public function __construct(private readonly \wpdb $db)
    {
    }

    public function createTable(): void
    {
        WordPressTables::run($this->db, 'CREATE TABLE IF NOT EXISTS `' . $this->table() . '` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `user_name` VARCHAR(400) NOT NULL DEFAULT \'\',
  `file_version` VARCHAR(32) NOT NULL DEFAULT \'\',
  `record_json` MEDIUMTEXT NOT NULL,
  PRIMARY KEY (`id`)
) ' . $this->db->get_charset_collate());
    }

    public function empty(): void
    {
        if ($this->exists()) {
            WordPressTables::run($this->db, 'DELETE FROM `' . $this->table() . '` WHERE 1 = 1');
        }
    }

    public function add(array $record): void
    {
        WordPressTables::run($this->db, $this->db->prepare(
            'INSERT INTO `' . $this->table() . '` (`created_at`, `user_id`, `user_name`, `file_version`, `record_json`) VALUES (%s, %d, %s, %s, %s)',
            (string) $record['ranAt'],
            (int) $record['userId'],
            mb_substr((string) $record['userName'], 0, 400),
            mb_substr((string) $record['fileVersion'], 0, 32),
            (string) json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        ));
        $this->trim();
    }

    public function latest(): array
    {
        if (!$this->exists()) {
            return [];
        }

        $out = [];
        foreach ($this->db->get_results($this->db->prepare('SELECT `id`, `record_json` FROM `' . $this->table() . '` ORDER BY `id` DESC LIMIT %d', ImportRecord::KEEP), 'ARRAY_A') as $row) {
            $out[] = ImportRecord::listed((int) $row['id'], self::decode((string) $row['record_json']));
        }

        return $out;
    }

    public function one(int $id): ?array
    {
        if (!$this->exists()) {
            return null;
        }
        $json = $this->db->get_var($this->db->prepare('SELECT `record_json` FROM `' . $this->table() . '` WHERE `id` = %d', $id));

        return $json === null ? null : self::decode((string) $json);
    }

    private function trim(): void
    {
        $old = \array_slice(array_map('intval', $this->db->get_col('SELECT `id` FROM `' . $this->table() . '` ORDER BY `id` DESC')), ImportRecord::KEEP);
        if ($old !== []) {
            WordPressTables::run($this->db, 'DELETE FROM `' . $this->table() . '` WHERE `id` IN (' . implode(',', $old) . ')');
        }
    }

    private function exists(): bool
    {
        return (new WordPressTables($this->db))->exists(self::TABLE);
    }

    private function table(): string
    {
        return WordPressTables::name($this->db, self::TABLE);
    }

    /** @phpstan-return array<string,mixed> */
    private static function decode(string $json): array
    {
        $record = json_decode($json, true);

        return \is_array($record) ? $record : [];
    }
}
