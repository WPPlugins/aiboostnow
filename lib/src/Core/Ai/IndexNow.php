<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Log\LogEntry;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Log\Severity;

defined('ABSPATH') or die;

final class IndexNow
{
    public const ENDPOINT = 'https://api.indexnow.org/indexnow';

    public const MAX_URLS = 10000;

    public const LOG_SOURCE = 'indexnow';

    /**
     * @param  list<string> $urls
     * @return array{host:string,key:string,keyLocation:string,urlList:list<string>}|null
     */
    public static function payload(string $baseUrl, string $key, array $urls): ?array
    {
        $key = trim($key);
        if (preg_match('/^[A-Za-z0-9\-]{8,128}$/', $key) !== 1) {
            return null;
        }

        $base = rtrim(trim($baseUrl), '/');
        $host = (string) parse_url($base, PHP_URL_HOST);
        if ($base === '' || $host === '') {
            return null;
        }

        $kept = [];
        foreach ($urls as $url) {
            $url = trim($url);
            if ($url === '' || \in_array($url, $kept, true)) {
                continue;
            }
            if (!self::belongsTo($url, $base)) {
                continue;
            }
            $kept[] = $url;
            if (\count($kept) >= self::MAX_URLS) {
                break;
            }
        }

        if ($kept === []) {
            return null;
        }

        return [
            'host'        => $host,
            'key'         => $key,
            'keyLocation' => $base . '/' . self::keyFileName($key),
            'urlList'     => $kept,
        ];
    }

    public static function statusOf(string $statusLine): int
    {
        if (preg_match('#^HTTP/\d(?:\.\d)? (\d{3})(?:\s|$)#', $statusLine, $m) !== 1) {
            return 0;
        }

        $status = (int) $m[1];

        return $status >= 100 && $status <= 599 ? $status : 0;
    }

    /**
     * @phpstan-param array{status:int,body:string} $result
     * @phpstan-param list<string>                  $urls
     */
    public static function logEntry(array $result, array $urls): LogEntry
    {
        $status   = $result['status'];
        $accepted = $status >= 200 && $status < 300;
        $count    = \count($urls);
        $noun     = $count === 1 ? 'address' : 'addresses';

        $context = ['status' => $status, 'addresses' => $count];
        if (!$accepted) {
            $context['reason'] = $result['body'];
        }
        $context['urls'] = self::urlsThatFit($context, $urls);

        return LogEntry::of(
            $accepted ? Severity::INFO : Severity::ERROR,
            $status > 0
                ? sprintf('IndexNow answered %d for %d %s.', $status, $count, $noun)
                : sprintf('IndexNow gave no answer for %d %s: %s', $count, $noun, $result['body']),
            $context,
            self::LOG_SOURCE
        );
    }

    /**
     * @phpstan-param array<string,mixed> $context
     * @phpstan-param list<string>        $urls
     * @phpstan-return list<string>
     */
    private static function urlsThatFit(array $context, array $urls): array
    {
        $room = LogPolicy::MAX_CONTEXT - \strlen((string) json_encode($context, JSON_UNESCAPED_SLASHES)) - 32;
        $kept = [];
        foreach ($urls as $url) {
            $room -= \strlen((string) json_encode($url, JSON_UNESCAPED_SLASHES)) + 1;
            if ($room < 0) {
                break;
            }
            $kept[] = $url;
        }

        return $kept;
    }

    public static function keyFileName(string $key): string
    {
        return trim($key) . '.txt';
    }

    public static function belongsTo(string $url, string $baseUrl): bool
    {
        $urlParts  = parse_url(trim($url));
        $baseParts = parse_url(rtrim(trim($baseUrl), '/'));

        if (!\is_array($urlParts) || !\is_array($baseParts)) {
            return false;
        }

        $scheme = strtolower((string) ($urlParts['scheme'] ?? ''));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return false;
        }

        if (isset($urlParts['user']) || isset($urlParts['pass'])) {
            return false;
        }
        if ($scheme !== strtolower((string) ($baseParts['scheme'] ?? ''))) {
            return false;
        }
        if ((int) ($urlParts['port'] ?? 0) !== (int) ($baseParts['port'] ?? 0)) {
            return false;
        }

        $urlHost  = strtolower((string) ($urlParts['host'] ?? ''));
        $baseHost = strtolower((string) ($baseParts['host'] ?? ''));
        if ($urlHost === '' || $baseHost === '' || $urlHost !== $baseHost) {
            return false;
        }

        $basePath = rtrim((string) ($baseParts['path'] ?? ''), '/');
        if ($basePath !== '') {
            $urlPath = (string) ($urlParts['path'] ?? '');
            if ($urlPath !== $basePath && !str_starts_with($urlPath, $basePath . '/')) {
                return false;
            }
        }

        return true;
    }
}
