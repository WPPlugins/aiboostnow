<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Extensions\ClaimedAddresses;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

final class SitemapRequest
{
    public const NONE  = 'none';
    public const MAIN  = 'main';
    public const INDEX = 'index';
    public const CHUNK = 'chunk';
    public const ASKED = 'asked';

    public const FILE_MAIN  = 'sitemap.xml';
    public const FILE_INDEX = 'sitemap-index.xml';

    private function __construct(
        public readonly string $kind,
        public readonly int $chunk,
        public readonly string $file = ''
    ) {
    }

    /**
     * @param string $basePath the site's base path, e.g. '' or '/sub' — `Uri::base(true)`
     */
    public static function fromPath(string $path, string $basePath = ''): self
    {
        $path = trim($path);
        if ($path === '') {
            return new self(self::NONE, 0);
        }

        $qm = strpos($path, '?');
        if ($qm !== false) {
            $path = substr($path, 0, $qm);
        }

        $basePath = trim($basePath);
        if ($basePath !== '' && $basePath !== '/') {
            $basePath = '/' . trim($basePath, '/');
            if (!str_starts_with($path, $basePath . '/') && $path !== $basePath) {
                return new self(self::NONE, 0);
            }
            $path = substr($path, \strlen($basePath));
        }

        if ($path === '' || $path[0] !== '/' || str_contains(substr($path, 1), '/')) {
            return new self(self::NONE, 0);
        }

        $file = substr($path, 1);

        if ($file === self::FILE_MAIN) {
            return new self(self::MAIN, 0);
        }
        if ($file === self::FILE_INDEX) {
            return new self(self::INDEX, 0);
        }
        if (preg_match('/^sitemap-([1-9]\d{0,2})\.xml$/', $file, $m) === 1) {
            return new self(self::CHUNK, (int) $m[1]);
        }

        return $file === '' ? new self(self::NONE, 0) : new self(self::ASKED, 0, $file);
    }

    public function isSitemap(): bool
    {
        return $this->kind !== self::NONE && $this->kind !== self::ASKED;
    }

    public function isAnsweredIn(ExtensionSlots $extensions): bool
    {
        if ($this->kind !== self::ASKED) {
            return $this->isSitemap();
        }

        return ClaimedAddresses::anyOf($extensions->ports(NewsSitemapPort::class), $this->file);
    }

    public static function chunkFile(int $number): string
    {
        return 'sitemap-' . max(1, $number) . '.xml';
    }
}
