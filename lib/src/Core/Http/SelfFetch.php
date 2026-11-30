<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

final class SelfFetch
{
    public const REFUSED_URL       = 'blocked-url';
    public const REFUSED_REDIRECT  = 'redirect-refused';
    public const REDIRECT_LOOP     = 'redirect-loop';
    public const TOO_MANY_REDIRECTS = 'too-many-redirects';

    public const NO_RESPONSE      = 'no-response';
    public const TRANSPORT_ERROR  = 'transport-error';

    public const TIMED_OUT        = 'timed-out';

    public const BROWSER_UA =
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
        . '(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';

    public const SELF_HEADER = 'X-AiBoost-Self-Fetch';
    public const SELF_HEADER_VALUE = '1';

    /** @phpstan-param array<string,mixed> $server */
    public static function isAsking(array $server): bool
    {
        $name = 'HTTP_' . strtoupper(str_replace('-', '_', self::SELF_HEADER));

        return ($server[$name] ?? null) === self::SELF_HEADER_VALUE;
    }

    private static ?HttpWirePort $wire = null;

    public static function sendThrough(?HttpWirePort $wire): ?HttpWirePort
    {
        $replaced   = self::$wire;
        self::$wire = $wire;

        return $replaced;
    }

    /**
     * @param \Closure(string):?string $hopGuard the wire-safe URL to fetch, or
     * @param string $method 'GET', 'HEAD' for a reachability probe that must not
     * @param array<string,string>|null $form the POST body, form-encoded on the
     * @return array{status:string,http:?int,body:?string,reason:string,url:string,headers:list<string>,chain:list<array{url:string,http:?int,nextUrl:string,refused:bool}>}
     */
    public static function guarded(
        string $url,
        \Closure $hopGuard,
        float $timeout = 6.0,
        int $maxHops = 5,
        string $method = 'GET',
        ?array $form = null
    ): array {
        $method = match (strtoupper($method)) {
            'HEAD'  => 'HEAD',
            'POST'  => 'POST',
            default => 'GET',
        };
        if ($method !== 'POST') {
            $form = null;
        }

        $chain = [];

        $current = $hopGuard($url);
        if ($current === null || $current === '') {
            return self::refused($url, self::REFUSED_URL, $chain);
        }

        $visited = [];

        for ($hop = 0; $hop <= $maxHops; $hop++) {
            if (isset($visited[$current])) {
                return self::refused($current, self::REDIRECT_LOOP, $chain);
            }
            $visited[$current] = true;

            try {
                $res = self::transport($current, $method, $timeout, $form);
            } catch (\Throwable $e) {
                return self::failed($current, self::TRANSPORT_ERROR, null, $chain);
            }

            $chain[] = ['url' => $current, 'http' => $res['http'], 'nextUrl' => '', 'refused' => false];
            $last    = \count($chain) - 1;

            $http  = $res['http'];
            $body  = $res['body'];
            $error = $res['error'];

            if ($error !== '') {
                return self::failed($current, $error, $http, $chain);
            }

            if ($http !== null && $http >= 300 && $http < 400) {
                if ($method === 'POST') {
                    $chain[$last]['refused'] = true;

                    return self::refused($current, self::REFUSED_REDIRECT, $chain);
                }

                $next = self::resolveLocation($current, $res['location']);
                if ($next === '') {
                    return self::failed($current, 'http-' . $http, $http, $chain);
                }

                $chain[$last]['nextUrl'] = $next;

                $allowed = $hopGuard($next);
                if ($allowed === null || $allowed === '') {
                    $chain[$last]['refused'] = true;

                    return self::refused($current, self::REFUSED_REDIRECT, $chain);
                }

                $current = $allowed;
                continue;
            }

            if ($http === null) {
                return self::failed($current, self::NO_RESPONSE, null, $chain);
            }

            if (!self::is2xx($http)) {
                return self::failed($current, 'http-' . $http, $http, $chain);
            }

            if ($method !== 'HEAD' && ($body === null || $body === '')) {
                return self::failed($current, self::NO_RESPONSE, $http, $chain);
            }

            return [
                'status'  => 'ok',
                'http'    => $http,
                'body'    => $method === 'HEAD' ? null : $body,
                'reason'  => '',
                'url'     => $current,
                'headers' => $res['headers'],
                'chain'   => $chain,
            ];
        }

        return self::refused($current, self::TOO_MANY_REDIRECTS, $chain);
    }

    /**
     * @param  list<array{url:string,http:?int,nextUrl:string,refused:bool}> $chain
     * @return array{status:string,http:?int,body:?string,reason:string,url:string,headers:list<string>,chain:list<array{url:string,http:?int,nextUrl:string,refused:bool}>}
     */
    private static function refused(string $lastAllowedUrl, string $reason, array $chain = []): array
    {
        return ['status' => 'refused', 'http' => null, 'body' => null, 'reason' => $reason, 'url' => $lastAllowedUrl, 'headers' => [], 'chain' => $chain];
    }

    /**
     * @param  list<array{url:string,http:?int,nextUrl:string,refused:bool}> $chain
     * @return array{status:string,http:?int,body:?string,reason:string,url:string,headers:list<string>,chain:list<array{url:string,http:?int,nextUrl:string,refused:bool}>}
     */
    private static function failed(string $url, string $reason, ?int $http, array $chain = []): array
    {
        return ['status' => 'failed', 'http' => $http, 'body' => null, 'reason' => $reason, 'url' => $url, 'headers' => [], 'chain' => $chain];
    }

    private static function is2xx(int $http): bool
    {
        return $http >= 200 && $http < 300;
    }

    public static function resolveLocation(string $base, string $location): string
    {
        $location = trim($location);
        if ($location === '') {
            return '';
        }

        if (preg_match('~^[a-z][a-z0-9+.\-]*://~i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($base);
        if (!is_array($parts) || empty($parts['host'])) {
            return '';
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $origin = $scheme . '://' . (string) $parts['host']
            . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');

        if (str_starts_with($location, '//')) {
            return $scheme . ':' . $location;
        }
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        $basePath = isset($parts['path']) && $parts['path'] !== ''
            ? (string) preg_replace('~/[^/]*$~', '/', (string) $parts['path'])
            : '/';
        if ($basePath === '' || !str_starts_with($basePath, '/')) {
            $basePath = '/';
        }

        return $origin . $basePath . $location;
    }

    /**
     * @param array<string,string>|null $form
     * @return array{body:?string,http:?int,location:string,headers:list<string>,error:string}
     */
    private static function transport(string $url, string $method, float $timeout, ?array $form = null): array
    {
        $wire = HttpUrl::forRequest($url);
        if ($wire === null) {
            return ['body' => null, 'http' => null, 'location' => '', 'headers' => [], 'error' => ''];
        }

        return self::hostsWire()->send($wire, $method, $timeout, self::BROWSER_UA, self::requestHeaders($method), $method === 'POST' ? http_build_query($form ?? []) : null);
    }

    /** @phpstan-return array<string,string> */
    private static function requestHeaders(string $method): array
    {
        $headers = [self::SELF_HEADER => self::SELF_HEADER_VALUE];
        if ($method === 'POST') {
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            $headers['Accept']       = 'application/json';
        }

        return $headers;
    }

    private static function hostsWire(): HttpWirePort
    {
        return self::$wire ?? throw new \LogicException(
            'The host has not said how it fetches: call SelfFetch::sendThrough() where the host says its facts.'
        );
    }
}
