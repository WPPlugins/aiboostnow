<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

final class PublicAddress
{
    /** @var (\Closure(string):list<string>)|null */
    public static ?\Closure $resolver = null;

    public static function allow(string $url): ?string
    {
        $wire = HttpUrl::forRequest($url);
        if ($wire === null) {
            return null;
        }

        $host = trim((string) parse_url($wire, PHP_URL_HOST), '[]');
        if ($host === '') {
            return null;
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : self::resolve($host);
        if ($ips === []) {
            return null;
        }

        foreach ($ips as $ip) {
            if (!self::isPublic($ip)) {
                return null;
            }
        }

        return $wire;
    }

    public static function isPublic(string $ip): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return false;
        }

        if (\strlen($bin) === 16 && str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
            $bin = substr($bin, 12);
        }

        if (\strlen($bin) === 4) {
            $v4 = (string) inet_ntop($bin);
            if (filter_var($v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }

            return !(\ord($bin[0]) === 100 && (\ord($bin[1]) & 0xC0) === 64);
        }

        if ($bin === str_repeat("\0", 16) || $bin === str_repeat("\0", 15) . "\1") {
            return false;
        }

        $first = \ord($bin[0]);

        return ($first & 0xFE) !== 0xFC
            && !($first === 0xFE && (\ord($bin[1]) & 0xC0) === 0x80);
    }

    /** @phpstan-return list<string> */
    private static function resolve(string $host): array
    {
        if (self::$resolver !== null) {
            return array_values((self::$resolver)($host));
        }

        $ips = [];
        $v4  = @gethostbynamel($host);
        if (\is_array($v4)) {
            $ips = $v4;
        }
        $v6 = @dns_get_record($host, DNS_AAAA);
        if (\is_array($v6)) {
            foreach ($v6 as $record) {
                if (!empty($record['ipv6'])) {
                    $ips[] = (string) $record['ipv6'];
                }
            }
        }

        return array_values($ips);
    }
}
