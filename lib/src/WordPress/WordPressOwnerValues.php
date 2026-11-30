<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class WordPressOwnerValues
{
    public const PREFIX = '_aiboost_';

    public const HOLDERS = ['post', 'term', 'user'];

    public function __construct(private readonly \wpdb $db)
    {
    }

    public function deleteAll(): void
    {
        foreach (self::HOLDERS as $holder) {
            foreach ($this->keysOf($holder) as $key) {
                if (delete_metadata($holder, 0, $key, '', true) === false && $this->keysOf($holder, $key) !== []) {
                    throw new \RuntimeException(esc_html(sprintf('the %s values under %s could not be deleted: %s', $holder, $key, $this->db->last_error)));
                }
            }
        }
    }

    /** @phpstan-return list<string> */
    private function keysOf(string $holder, string $only = ''): array
    {
        $table = $this->table($holder);
        if ($this->db->get_var($this->db->prepare('SHOW TABLES LIKE %s', $this->db->esc_like($table))) !== $table) {
            return [];
        }
        $sql   = 'SELECT DISTINCT `meta_key` FROM `' . $table . '` WHERE SUBSTR(`meta_key`, 1, %d) = %s';
        $args  = [\strlen(self::PREFIX), self::PREFIX];
        if ($only !== '') {
            $sql   .= ' AND `meta_key` = %s';
            $args[] = $only;
        }
        $keys = $this->db->get_col($this->db->prepare($sql, ...$args));
        if ($this->db->last_error !== '') {
            throw new \RuntimeException(esc_html(sprintf('the %s values could not be read: %s', $holder, $this->db->last_error)));
        }

        return array_values(array_map('strval', $keys));
    }

    private function table(string $holder): string
    {
        $property = $holder . 'meta';

        return isset($this->db->$property) ? (string) $this->db->$property : $this->db->prefix . $property;
    }
}
