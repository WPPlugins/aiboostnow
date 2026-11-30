<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapDate
{
    public static function w3cUtc(\DateTimeInterface $time): string
    {
        return \DateTimeImmutable::createFromInterface($time)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s') . '+00:00';
    }

    public static function normaliseDate(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m) !== 1 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }
        $day = $m[1] . '-' . $m[2] . '-' . $m[3];

        if (preg_match('/^\d{4}-\d{2}-\d{2}[T ]([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d)(?:\.\d+)?)?\s*(Z|[+-]\d{2}:?\d{2})?$/i', $value, $t) !== 1) {
            return $day;
        }

        try {
            $time = new \DateTimeImmutable(
                sprintf('%sT%s:%s:%s', $day, $t[1], $t[2], ($t[3] ?? '') === '' ? '00' : $t[3]),
                new \DateTimeZone(self::zoneOf($t[4] ?? ''))
            );
        } catch (\Throwable $e) {
            return $day;
        }

        return self::w3cUtc($time);
    }

    private static function zoneOf(string $offset): string
    {
        if ($offset === '' || strtoupper($offset) === 'Z') {
            return 'UTC';
        }

        return \strlen($offset) === 5 ? substr($offset, 0, 3) . ':' . substr($offset, 3) : $offset;
    }
}
