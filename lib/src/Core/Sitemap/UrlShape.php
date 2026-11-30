<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Host\HostFacts;

defined('ABSPATH') or die;

final class UrlShape
{
    public static function isSefShaped(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }

        $parts = parse_url($url);
        if ($parts === false) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return false;
        }
        if (trim((string) ($parts['host'] ?? '')) === '') {
            return false;
        }

        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            return false;
        }

        return !self::carriesRoutingVars((string) ($parts['query'] ?? ''));
    }

    public static function routingVarsIn(string $url): array
    {
        $parts = parse_url(trim($url));
        if ($parts === false) {
            return [];
        }

        return self::routingKeys((string) ($parts['query'] ?? ''));
    }

    public static function normalise(string $url): string
    {
        $parts = parse_url(trim($url));
        if ($parts === false) {
            return trim($url);
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower((string) ($parts['host'] ?? ''));
        $port   = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        $path   = (string) ($parts['path'] ?? '');

        if ($path !== '/' && $path !== '') {
            $path = rtrim($path, '/');
        }
        if ($path === '') {
            $path = '/';
        }

        $query = '';
        $raw   = (string) ($parts['query'] ?? '');
        if ($raw !== '') {
            $pairs = [];
            parse_str($raw, $pairs);
            ksort($pairs);
            $query = '?' . http_build_query($pairs);
        }

        return $scheme . '://' . $host . $port . $path . $query;
    }

    private static function carriesRoutingVars(string $query): bool
    {
        return self::routingKeys($query) !== [];
    }

    /** @return list<string> */
    private static function routingKeys(string $query): array
    {
        if (trim($query) === '') {
            return [];
        }

        $pairs = [];
        parse_str($query, $pairs);

        $unrouted = HostFacts::addressWords()->unroutedAddressVariables;
        $found    = [];
        foreach (array_keys($pairs) as $key) {
            if (\in_array(strtolower((string) $key), $unrouted, true)) {
                $found[] = strtolower((string) $key);
            }
        }

        return $found;
    }
}
