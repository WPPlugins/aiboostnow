<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

final class ScanRows
{
    /**
     * @phpstan-param list<array<string,mixed>> $results the verdicts a step produced
     * @phpstan-return array{queue:string,results:string,ended:bool} the two columns to write, encoded
     */
    public static function advanced(ScanJob $job, array $results, string $now): array
    {
        $checked = [];
        foreach ($results as $row) {
            $checked[(string) ($row['url'] ?? '')] = true;
        }

        $queue = array_values(array_filter(
            $job->queue,
            static fn (array $entry): bool => !isset($checked[$entry['url']])
        ));

        $have = [];
        foreach ($job->results as $row) {
            $have[(string) ($row['url'] ?? '')] = true;
        }
        $fresh = array_values(array_filter(
            $results,
            static fn (array $row): bool => !isset($have[(string) ($row['url'] ?? '')])
        ));

        foreach ($fresh as $i => $row) {
            $fresh[$i]['checkedAt'] = $now;
        }

        return [
            'queue'   => self::encode($queue),
            'results' => self::encode([...$job->results, ...$fresh]),
            'ended'   => $queue === [],
        ];
    }

    /**
     * @phpstan-param list<array<string,mixed>> $runs `results_json` and `started_at` of the kept runs, newest first
     * @phpstan-return array<string,array<string,mixed>>
     */
    public static function latestByUrl(array $runs): array
    {
        $out = [];
        foreach ($runs as $run) {
            $results = json_decode((string) ($run['results_json'] ?? '[]'), true);
            if (!\is_array($results)) {
                continue;
            }
            foreach ($results as $result) {
                if (!\is_array($result)) {
                    continue;
                }
                $url = (string) ($result['url'] ?? '');
                if ($url === '' || isset($out[$url])) {
                    continue;
                }
                $result['checkedAt'] = (string) ($result['checkedAt'] ?? '') !== ''
                    ? (string) $result['checkedAt']
                    : (string) ($run['started_at'] ?? '');
                $out[$url] = $result;
            }
        }

        return $out;
    }

    /** @phpstan-param array<string,mixed> $row */
    public static function job(array $row): ScanJob
    {
        $status = (string) ($row['status'] ?? ScanJob::RUNNING);

        return new ScanJob(
            (int) ($row['id'] ?? 0),
            \in_array($status, ScanJob::STATUSES, true) ? $status : ScanJob::CANCELLED,
            (int) ($row['total_urls'] ?? 0),
            self::decodeQueue((string) ($row['queue_json'] ?? '')),
            self::decodeResults((string) ($row['results_json'] ?? '')),
            (string) ($row['started_at'] ?? ''),
            (string) ($row['finished_at'] ?? ''),
            (string) ($row['updated_at'] ?? ''),
            (bool) ($row['truncated'] ?? false)
        );
    }

    /** @phpstan-param array<int,mixed> $value */
    public static function encode(array $value): string
    {
        return (string) json_encode(
            array_values($value),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    /**
     * @phpstan-return list<array{url:string,kind:string,title:string}>
     */
    private static function decodeQueue(string $json): array
    {
        $out = [];
        foreach (self::decode($json) as $row) {
            if (!\is_array($row) || !isset($row['url'])) {
                continue;
            }
            $out[] = [
                'url'   => (string) $row['url'],
                'kind'  => (string) ($row['kind'] ?? ''),
                'title' => (string) ($row['title'] ?? ''),
            ];
        }

        return $out;
    }

    /** @phpstan-return list<array<string,mixed>> */
    private static function decodeResults(string $json): array
    {
        $out = [];
        foreach (self::decode($json) as $row) {
            if (\is_array($row)) {
                $out[] = $row;
            }
        }

        return $out;
    }

    /** @phpstan-return list<mixed> */
    private static function decode(string $json): array
    {
        $value = json_decode($json, true);

        return \is_array($value) ? array_values($value) : [];
    }
}
