<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

final class HttpUrl
{
    private const PATH_SAFE = "-._~!$&'()*+,;=:@";

    private const QUERY_SAFE = "-._~!$&'()*+,;=:@/?[]";

    public static function forRequest(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        $host = (string) ($parts['host'] ?? '');
        if ($host === '') {
            return null;
        }
        $host = self::encodeHost($host);
        if ($host === null) {
            return null;
        }

        $out = $scheme . '://';

        if (isset($parts['user']) && $parts['user'] !== '') {
            $out .= self::encode((string) $parts['user'], self::PATH_SAFE);
            if (isset($parts['pass']) && $parts['pass'] !== '') {
                $out .= ':' . self::encode((string) $parts['pass'], self::PATH_SAFE);
            }
            $out .= '@';
        }

        $out .= $host;

        if (isset($parts['port'])) {
            $out .= ':' . (int) $parts['port'];
        }

        if (isset($parts['path']) && $parts['path'] !== '') {
            $segments = explode('/', (string) $parts['path']);
            $out .= implode('/', array_map(
                static fn (string $seg): string => self::encode($seg, self::PATH_SAFE),
                $segments
            ));
        }

        if (isset($parts['query']) && $parts['query'] !== '') {
            $out .= '?' . self::encode((string) $parts['query'], self::QUERY_SAFE);
        }

        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            $out .= '#' . self::encode((string) $parts['fragment'], self::QUERY_SAFE);
        }

        if (filter_var($out, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $out;
    }

    public static function isValid(string $url): bool
    {
        return self::forRequest($url) !== null;
    }

    private static function encode(string $value, string $safe): string
    {
        $out    = '';
        $length = strlen($value);

        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];

            if (
                $char === '%'
                && $i + 2 < $length
                && ctype_xdigit($value[$i + 1])
                && ctype_xdigit($value[$i + 2])
            ) {
                $out .= '%' . strtoupper(substr($value, $i + 1, 2));
                $i   += 2;
                continue;
            }

            if (
                ($char >= 'A' && $char <= 'Z')
                || ($char >= 'a' && $char <= 'z')
                || ($char >= '0' && $char <= '9')
                || strpos($safe, $char) !== false
            ) {
                $out .= $char;
                continue;
            }

            $out .= '%' . strtoupper(bin2hex($char));
        }

        return $out;
    }

    private static function encodeHost(string $host): ?string
    {
        $host = trim($host, '[]');
        if ($host === '') {
            return null;
        }

        if (strpos($host, ':') !== false && preg_match('~^[0-9a-fA-F:.]+$~', $host) === 1) {
            return '[' . $host . ']';
        }

        if (self::isAscii($host)) {
            return strtolower($host);
        }

        if (!function_exists('idn_to_ascii')) {
            return null;
        }

        $ascii = @idn_to_ascii($host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);

        return is_string($ascii) && $ascii !== '' ? strtolower($ascii) : null;
    }

    private static function isAscii(string $value): bool
    {
        return preg_match('~[^\x20-\x7E]~', $value) !== 1;
    }
}
