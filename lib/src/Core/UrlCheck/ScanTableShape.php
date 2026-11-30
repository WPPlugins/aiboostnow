<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

final class ScanTableShape
{
    public const TABLE = '#__aiboost_url_scan_runs';

    public const KEEP_RUNS = 5;

    public const OK = '';

    public const NO_TABLE = 'no-table';

    public const FOREIGN = 'table-foreign';

    /**
     * @var list<string>
     */
    public const COLUMNS = [
        'id', 'status', 'total_urls', 'queue_json', 'results_json',
        'truncated', 'started_at', 'finished_at', 'updated_at',
    ];

    /**
     * @param list<string>|null $columns the table's column names, or null when
     */
    public static function verdict(?array $columns): string
    {
        if ($columns === null || $columns === []) {
            return self::NO_TABLE;
        }

        $have = array_map(static fn ($name): string => strtolower(trim((string) $name)), $columns);

        foreach (self::COLUMNS as $needed) {
            if (!\in_array($needed, $have, true)) {
                return self::FOREIGN;
            }
        }

        return self::OK;
    }
}
