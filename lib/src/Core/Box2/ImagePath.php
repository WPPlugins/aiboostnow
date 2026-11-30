<?php

/**
 * @package     AiBoost\V1\Core\Box2
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box2;

defined('ABSPATH') or die;

final class ImagePath
{
    public static function normalise(string $raw, ?ImageReferenceCleaner $host = null): string
    {
        $path = trim($raw);
        if ($path === '') {
            return '';
        }

        if ($host !== null) {
            $path = trim($host->clean($path));
        }

        if ($path === '') {
            return '';
        }

        if (self::isAbsoluteUrl($path)) {
            return $path;
        }

        $path = ltrim((string) preg_replace('#//+#', '/', str_replace('\\', '/', $path)), '/');

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                return '';
            }
        }

        return $path;
    }

    public static function isAbsoluteUrl(string $path): bool
    {
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }
}
