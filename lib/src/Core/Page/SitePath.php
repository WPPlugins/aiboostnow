<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

final class SitePath
{
    /**
     * @param string       $basePath
     * @param list<string> $sefPrefixes
     */
    public static function reduce(string $path, string $basePath = '', array $sefPrefixes = []): string
    {
        return self::splitSefCode($path, $basePath, $sefPrefixes)[1];
    }

    /**
     * @phpstan-param list<string> $sefPrefixes
     * @phpstan-return array{0:string,1:string}
     */
    public static function splitSefCode(string $path, string $basePath = '', array $sefPrefixes = []): array
    {
        $path = self::normalise($path);
        if ($path === '' || $path === '/') {
            return ['', $path];
        }

        $path = self::stripLeadingSegment($path, [self::normalise($basePath)]);

        $path = self::stripLeadingSegment($path, [self::normalise('index.php')]);

        foreach ($sefPrefixes as $prefix) {
            $prefix   = self::normalise((string) $prefix);
            $stripped = self::stripLeadingSegment($path, [$prefix]);
            if ($stripped !== $path) {
                return [substr($prefix, 1), $stripped];
            }
        }

        return ['', $path];
    }

    /**
     * @param list<string> $segments
     */
    private static function stripLeadingSegment(string $path, array $segments): string
    {
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '/') {
                continue;
            }
            if ($path === $segment) {
                return '/';
            }
            if (str_starts_with($path, $segment . '/')) {
                $stripped = substr($path, \strlen($segment));

                return $stripped === '' ? '/' : $stripped;
            }
        }

        return $path;
    }

    private static function normalise(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        return self::tidy(rawurldecode($path));
    }

    public static function tidy(string $path): string
    {
        $path = trim(mb_strtolower($path, 'UTF-8'));
        if ($path === '') {
            return '';
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }
}
