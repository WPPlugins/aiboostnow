<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Log\ErrorLogPort;
use AiBoost\V1\Core\Log\ErrorLogReadPort;
use AiBoost\V1\Core\Log\LogEntry;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Log\LogQuery;
use AiBoost\V1\Core\Log\LogRows;

defined('ABSPATH') or die;

final class WordPressErrorLog implements ErrorLogPort, ErrorLogReadPort
{
    private static bool $trimmedThisRequest = false;

    public function __construct(private readonly \wpdb $db, bool $trimAgain = false)
    {
        if ($trimAgain) {
            self::$trimmedThisRequest = false;
        }
    }

    public function write(LogEntry $entry): bool
    {
        $done = $this->db->query($this->db->prepare(
            'INSERT INTO `' . $this->table() . '` (`created_at`, `severity`, `source`, `message`, `context_json`, `request_id`)'
            . ' VALUES (%s, %s, %s, %s, %s, %s)',
            gmdate('Y-m-d H:i:s'),
            $entry->severity,
            $entry->source,
            $entry->message,
            $entry->contextJson(),
            $entry->requestId
        ));
        if ($done === false) {
            @error_log(sprintf(
                '[AI Boost][%s][%s] %s (error log unwritable: %s)',
                strtoupper($entry->severity),
                $entry->source !== '' ? $entry->source : 'aiboost',
                $entry->message,
                $this->db->last_error
            ));

            return false;
        }
        $this->trimOnce();

        return true;
    }

    public function newestOf(string $source): ?array
    {
        $row = $this->db->get_row($this->db->prepare(
            'SELECT `severity`, `created_at` FROM `' . $this->table() . '` WHERE `source` = %s ORDER BY `id` DESC LIMIT 1',
            $source
        ), 'ARRAY_A');
        if (!\is_array($row)) {
            return null;
        }

        return [
            'severity' => (string) ($row['severity'] ?? ''),
            'at'       => (int) strtotime((string) ($row['created_at'] ?? '') . ' UTC'),
        ];
    }

    public function unusableReason(): string
    {
        $name = $this->table();
        if ($this->db->get_var($this->db->prepare('SHOW TABLES LIKE %s', $this->db->esc_like($name))) !== $name) {
            return 'no-table';
        }
        $columns = $this->db->get_col('SHOW COLUMNS FROM `' . $name . '`');
        if ($this->lastQueryFailed()) {
            return 'no-table';
        }

        return array_diff(LogRows::COLUMNS, $columns) === [] ? '' : 'table-foreign';
    }

    public function read(LogQuery $query): array
    {
        [$where, $args] = $this->conditions($query);

        $total = $this->db->get_var($this->prepared('SELECT COUNT(*) FROM `' . $this->table() . '` WHERE ' . $where, $args));
        if ($this->lastQueryFailed()) {
            return ['rows' => [], 'total' => 0, 'sources' => [], 'failed' => true];
        }

        $rows = $this->db->get_results($this->prepared(
            'SELECT `' . implode('`, `', LogRows::COLUMNS) . '` FROM `' . $this->table() . '` WHERE ' . $where
            . ' ORDER BY `id` DESC LIMIT %d OFFSET %d',
            [...$args, $query->limit, $query->offset]
        ), 'ARRAY_A');
        if ($this->lastQueryFailed()) {
            return ['rows' => [], 'total' => 0, 'sources' => [], 'failed' => true];
        }

        $sources = $this->db->get_col($this->db->prepare(
            'SELECT DISTINCT `source` FROM `' . $this->table() . "` WHERE `source` <> '' ORDER BY `source` ASC LIMIT %d",
            LogRows::SOURCE_LIMIT
        ));
        if ($this->lastQueryFailed()) {
            return ['rows' => [], 'total' => 0, 'sources' => [], 'failed' => true];
        }

        return [
            'rows'    => LogRows::present(\is_array($rows) ? array_values($rows) : []),
            'total'   => (int) $total,
            'sources' => array_values(array_map('strval', $sources)),
            'failed'  => false,
        ];
    }

    public function summary(): array
    {
        $table  = $this->table();
        $total  = $this->db->get_var('SELECT COUNT(*) FROM `' . $table . '`');
        $failed = $this->lastQueryFailed();
        $errors = $this->db->get_var($this->db->prepare(
            'SELECT COUNT(*) FROM `' . $table . '` WHERE `severity` = %s AND `created_at` >= %s',
            'error',
            gmdate('Y-m-d H:i:s', time() - 86400)
        ));
        $failed = $this->lastQueryFailed() || $failed;
        $lastAt = $this->db->get_var('SELECT MAX(`created_at`) FROM `' . $table . '`');
        if ($this->lastQueryFailed() || $failed) {
            return ['total' => 0, 'errors24h' => 0, 'lastAt' => ''];
        }

        return ['total' => (int) $total, 'errors24h' => (int) $errors, 'lastAt' => (string) $lastAt];
    }

    public function clear(): bool
    {
        return $this->db->query('DELETE FROM `' . $this->table() . '`') !== false;
    }

    public function tableName(): string
    {
        return $this->table();
    }

    /** @phpstan-return array{0:string, 1:list<string>} */
    private function conditions(LogQuery $query): array
    {
        $where = [];
        $args  = [];

        if ($query->hasSeverityFilter()) {
            $where[] = '`severity` IN (' . implode(',', array_fill(0, \count($query->severities), '%s')) . ')';
            $args    = [...$args, ...array_values($query->severities)];
        }

        if ($query->hasSource()) {
            $where[] = '`source` = %s';
            $args[]  = $query->source;
        }

        if ($query->hasTerm()) {
            $where[] = "(`message` LIKE %s ESCAPE '" . LogQuery::ESCAPE_CHAR . "' OR `context_json` LIKE %s ESCAPE '" . LogQuery::ESCAPE_CHAR . "')";
            $args[]  = $query->likeTerm();
            $args[]  = $query->likeTerm();
        }

        if ($query->hasOrigin()) {
            $where[] = '`source` ' . ($query->origin === LogQuery::ORIGIN_FRONTEND ? 'LIKE' : 'NOT LIKE') . ' %s';
            $args[]  = LogQuery::FRONTEND_PREFIX . '%';
        }

        return [$where === [] ? '1=1' : implode(' AND ', $where), $args];
    }

    private function lastQueryFailed(): bool
    {
        return $this->db->last_error !== '';
    }

    /** @phpstan-param list<string|int> $args */
    private function prepared(string $sql, array $args): string
    {
        return $args === [] ? $sql : $this->db->prepare($sql, ...$args);
    }

    private function trimOnce(): void
    {
        if (self::$trimmedThisRequest) {
            return;
        }
        self::$trimmedThisRequest = true;

        $this->db->query($this->db->prepare(
            'DELETE FROM `' . $this->table() . '` WHERE `created_at` < %s',
            gmdate('Y-m-d H:i:s', time() - (LogPolicy::RETENTION_DAYS * 86400))
        ));
        $oldestKept = (int) $this->db->get_var($this->db->prepare(
            'SELECT `id` FROM `' . $this->table() . '` ORDER BY `id` DESC LIMIT 1 OFFSET %d',
            LogPolicy::RETENTION_ROWS - 1
        ));
        if ($oldestKept > 0) {
            $this->db->query($this->db->prepare('DELETE FROM `' . $this->table() . '` WHERE `id` < %d', $oldestKept));
        }
    }

    private function table(): string
    {
        return WordPressTables::name($this->db, WordPressTables::ERROR_LOG);
    }
}
