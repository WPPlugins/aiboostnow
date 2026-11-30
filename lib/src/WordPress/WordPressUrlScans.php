<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\UrlCheck\ScanJob;
use AiBoost\V1\Core\UrlCheck\ScanRows;
use AiBoost\V1\Core\UrlCheck\ScanStorePort;
use AiBoost\V1\Core\UrlCheck\ScanTableShape;

defined('ABSPATH') or die;

final class WordPressUrlScans implements ScanStorePort
{
    private const COLUMNS = '`id`, `status`, `total_urls`, `queue_json`, `results_json`, `truncated`, `started_at`, `finished_at`, `updated_at`';

    private ?string $usable = null;

    public function __construct(private readonly \wpdb $db)
    {
    }

    public function createTable(): void
    {
        WordPressTables::run($this->db, 'CREATE TABLE IF NOT EXISTS `' . $this->table() . '` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status` VARCHAR(20) NOT NULL DEFAULT \'running\',
  `total_urls` INT UNSIGNED NOT NULL DEFAULT 0,
  `queue_json` MEDIUMTEXT NULL,
  `results_json` MEDIUMTEXT NULL,
  `truncated` TINYINT(1) NOT NULL DEFAULT 0,
  `started_at` DATETIME NOT NULL,
  `finished_at` DATETIME NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_aiboost_url_scan_status` (`status`)
) ' . $this->db->get_charset_collate());
    }

    public function dropTable(): void
    {
        WordPressTables::run($this->db, 'DROP TABLE IF EXISTS `' . $this->table() . '`');
    }

    public function empty(): void
    {
        if ($this->usable() === ScanTableShape::OK) {
            WordPressTables::run($this->db, 'DELETE FROM `' . $this->table() . '` WHERE 1 = 1');
        }
    }

    public function usable(): string
    {
        if ($this->usable !== null) {
            return $this->usable;
        }
        $name = $this->table();
        if ($this->db->get_var($this->db->prepare('SHOW TABLES LIKE %s', $this->db->esc_like($name))) !== $name) {
            return $this->usable = ScanTableShape::NO_TABLE;
        }

        return $this->usable = ScanTableShape::verdict($this->db->get_col('SHOW COLUMNS FROM `' . $name . '`'));
    }

    public function running(): ?ScanJob
    {
        if ($this->usable() !== ScanTableShape::OK) {
            return null;
        }

        return $this->one($this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM `' . $this->table() . '` WHERE `status` = %s ORDER BY `id` ASC LIMIT 1',
            ScanJob::RUNNING
        ));
    }

    public function start(array $queue, bool $truncated): ?int
    {
        if ($this->usable() !== ScanTableShape::OK) {
            return null;
        }
        $now = gmdate('Y-m-d H:i:s');

        $written = $this->db->query($this->db->prepare(
            'INSERT INTO `' . $this->table() . '` (`status`, `total_urls`, `queue_json`, `results_json`, `truncated`, `started_at`, `finished_at`, `updated_at`)'
            . ' VALUES (%s, %d, %s, %s, %d, %s, NULL, %s)',
            ScanJob::RUNNING,
            \count($queue),
            ScanRows::encode($queue),
            '[]',
            $truncated ? 1 : 0,
            $now,
            $now
        ));
        $id = $written === false ? 0 : (int) $this->db->insert_id;
        if ($id <= 0) {
            return null;
        }

        $older = $this->db->get_var($this->db->prepare(
            'SELECT `id` FROM `' . $this->table() . '` WHERE `status` = %s AND `id` < %d ORDER BY `id` ASC LIMIT 1',
            ScanJob::RUNNING,
            $id
        ));
        if ($older !== null && (int) $older > 0) {
            $this->cancel($id);

            return null;
        }

        $this->prune();

        return $id;
    }

    public function latest(): ?ScanJob
    {
        if ($this->usable() !== ScanTableShape::OK) {
            return null;
        }

        return $this->one('SELECT ' . self::COLUMNS . ' FROM `' . $this->table() . '` ORDER BY `id` DESC LIMIT 1');
    }

    public function advance(int $id, array $results): ?ScanJob
    {
        if ($this->usable() !== ScanTableShape::OK) {
            return null;
        }
        $job = $this->read($id);
        if ($job === null || $job->status !== ScanJob::RUNNING) {
            return $job;
        }
        $now  = gmdate('Y-m-d H:i:s');
        $next = ScanRows::advanced($job, $results, $now);
        $set  = '`queue_json` = %s, `results_json` = %s, `updated_at` = %s';
        $args = [$next['queue'], $next['results'], $now];
        if ($next['ended']) {
            $set .= ', `status` = %s, `finished_at` = %s';
            array_push($args, ScanJob::DONE, $now);
        }

        $this->db->query($this->db->prepare(
            'UPDATE `' . $this->table() . '` SET ' . $set . ' WHERE `id` = %d AND `status` = %s',
            ...[...$args, $id, ScanJob::RUNNING]
        ));

        return $this->read($id);
    }

    public function cancel(int $id): ?ScanJob
    {
        if ($this->usable() !== ScanTableShape::OK) {
            return null;
        }
        $now = gmdate('Y-m-d H:i:s');

        $this->db->query($this->db->prepare(
            'UPDATE `' . $this->table() . '` SET `status` = %s, `finished_at` = %s, `updated_at` = %s WHERE `id` = %d AND `status` = %s',
            ScanJob::CANCELLED,
            $now,
            $now,
            $id,
            ScanJob::RUNNING
        ));

        return $this->read($id);
    }

    public function read(int $id): ?ScanJob
    {
        if ($this->usable() !== ScanTableShape::OK) {
            return null;
        }

        return $this->one($this->db->prepare('SELECT ' . self::COLUMNS . ' FROM `' . $this->table() . '` WHERE `id` = %d', $id));
    }

    public function latestByUrl(): array
    {
        if ($this->usable() !== ScanTableShape::OK) {
            return [];
        }

        return ScanRows::latestByUrl($this->db->get_results($this->db->prepare(
            'SELECT `results_json`, `started_at` FROM `' . $this->table() . '` ORDER BY `id` DESC LIMIT %d',
            ScanTableShape::KEEP_RUNS
        ), 'ARRAY_A'));
    }

    private function prune(): void
    {
        $keep = array_map('intval', $this->db->get_col($this->db->prepare(
            'SELECT `id` FROM `' . $this->table() . '` ORDER BY `id` DESC LIMIT %d',
            ScanTableShape::KEEP_RUNS
        )));
        if ($keep === []) {
            return;
        }

        $this->db->query($this->db->prepare(
            'DELETE FROM `' . $this->table() . '` WHERE `id` NOT IN (' . implode(',', array_fill(0, \count($keep), '%d')) . ')',
            ...$keep
        ));
    }

    private function one(string $sql): ?ScanJob
    {
        $row = $this->db->get_row($sql, 'ARRAY_A');

        return \is_array($row) ? ScanRows::job($row) : null;
    }

    private function table(): string
    {
        return WordPressTables::name($this->db, ScanTableShape::TABLE);
    }
}
