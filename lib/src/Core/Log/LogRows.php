<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

final class LogRows
{
    public const COLUMNS = [
        'id', 'created_at', 'severity', 'source', 'message', 'context_json', 'request_id',
    ];

    public const SOURCE_LIMIT = 100;

    /**
     * @phpstan-param  array<int,array<string,mixed>> $rows
     * @phpstan-return array<int,array<string,mixed>>
     */
    public static function present(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $raw     = (string) ($row['context_json'] ?? '');
            $decoded = $raw !== '' ? json_decode($raw, true) : null;

            $out[] = [
                'id'        => (int) ($row['id'] ?? 0),
                'createdAt' => (string) ($row['created_at'] ?? ''),
                'severity'  => (string) ($row['severity'] ?? ''),
                'source'    => (string) ($row['source'] ?? ''),
                'message'   => (string) ($row['message'] ?? ''),
                'requestId' => (string) ($row['request_id'] ?? ''),
                'context'   => \is_array($decoded) ? $decoded : ($raw !== '' ? $raw : null),
            ];
        }

        return $out;
    }
}
