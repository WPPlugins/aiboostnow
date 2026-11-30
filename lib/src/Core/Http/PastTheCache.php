<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

final class PastTheCache
{
    public const PARAM = 'nc';

    public static function token(): string
    {
        return bin2hex(random_bytes(6));
    }

    public static function address(string $url, string $token): string
    {
        [$before, $fragment] = self::splitFragment($url);

        return $before . (str_contains($before, '?') ? '&' : '?') . self::pair($token) . $fragment;
    }

    public static function plain(string $url, string $token): string
    {
        [$before, $fragment] = self::splitFragment($url);

        $at = strpos($before, '?');
        if ($at === false) {
            return $url;
        }

        $kept = array_filter(
            explode('&', substr($before, $at + 1)),
            static fn (string $pair): bool => $pair !== self::pair($token)
        );

        return substr($before, 0, $at) . ($kept === [] ? '' : '?' . implode('&', $kept)) . $fragment;
    }

    private static function pair(string $token): string
    {
        return self::PARAM . '=' . rawurlencode($token);
    }

    /** @phpstan-return array{0:string,1:string} */
    private static function splitFragment(string $url): array
    {
        $at = strpos($url, '#');

        return $at === false ? [$url, ''] : [substr($url, 0, $at), substr($url, $at)];
    }
}
