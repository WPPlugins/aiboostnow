<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Served\SiteFilesPort;

defined('ABSPATH') or die;

final class WordPressSiteFiles implements SiteFilesPort
{
    private const SERVED = ['robots.txt', 'sitemap.xml', 'llms.txt'];

    private readonly WordPressFilesInTheSiteRoot $files;

    public function __construct(?string $root = null)
    {
        $this->files = new WordPressFilesInTheSiteRoot($root ?? self::siteRoot(), self::SERVED);
    }

    public static function siteRoot(): string
    {
        $uploads = wp_upload_dir(null, false);
        $root    = self::homePath($uploads['basedir'], (string) get_option('home', ''), $uploads['baseurl']);
        if ($root !== null) {
            return $root;
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        return get_home_path();
    }

    public static function homePath(string $folder, string $home, string $folderUrl): ?string
    {
        $homeParts   = wp_parse_url($home);
        $folderParts = wp_parse_url($folderUrl);
        if ($folder === '' || !\is_array($homeParts) || !\is_array($folderParts) || strtolower((string) ($homeParts['host'] ?? '')) !== strtolower((string) ($folderParts['host'] ?? ''))) {
            return null;
        }
        $homePath   = rtrim((string) ($homeParts['path'] ?? ''), '/');
        $folderPath = rtrim((string) ($folderParts['path'] ?? ''), '/');
        $disk       = rtrim(str_replace('\\', '/', $folder), '/');
        if (!str_starts_with($folderPath, $homePath . '/')) {
            return null;
        }
        $below = substr($folderPath, \strlen($homePath));

        return str_ends_with($disk, $below) ? substr($disk, 0, -\strlen($below)) . '/' : null;
    }

    public function baseUrl(): string
    {
        return rtrim(home_url(), '/');
    }

    public function pinnedBaseUrl(): string
    {
        return '';
    }

    public function exists(string $name): bool
    {
        return $this->files->exists($name);
    }

    public function read(string $name): ?string
    {
        return $this->files->read($name);
    }

    public function isWritable(string $name): bool
    {
        return $this->files->isWritable($name);
    }

    public function write(string $name, string $contents): bool
    {
        return $this->files->write($name, $contents);
    }

    public function delete(string $name): bool
    {
        return $this->files->delete($name);
    }
}
