<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class WordPressFilesInTheSiteRoot
{
    private const NEW_FILE_MODE = 0644;

    private static \WP_Filesystem_Base|false|null $filesystem = null;

    /** @phpstan-param list<string> $writable */
    public function __construct(
        private readonly string $root,
        private readonly array $writable
    ) {
    }

    public static function filesystem(): ?\WP_Filesystem_Base
    {
        if (self::$filesystem === null) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            $opened           = WP_Filesystem(false, false, true);
            $filesystem       = $GLOBALS['wp_filesystem'] ?? null;
            self::$filesystem = $opened === true && $filesystem instanceof \WP_Filesystem_Base ? $filesystem : false;
        }

        return self::$filesystem === false ? null : self::$filesystem;
    }

    public function exists(string $name): bool
    {
        $path = $this->pathFor($name);

        return $path !== null && is_file($path);
    }

    public function read(string $name): ?string
    {
        $path = $this->pathFor($name);
        if ($path === null || !is_file($path) || !is_readable($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        return \is_string($contents) ? $contents : null;
    }

    public function isWritable(string $name): bool
    {
        $path       = $this->pathFor($name);
        $filesystem = self::filesystem();
        if ($path === null || $filesystem === null) {
            return false;
        }

        return $filesystem->is_writable(\dirname($path)) && (!is_file($path) || $filesystem->is_writable($path));
    }

    public function write(string $name, string $contents): bool
    {
        $path       = $this->pathFor($name);
        $filesystem = self::filesystem();
        if ($path === null || $filesystem === null || !$this->isWritable($name)) {
            return false;
        }
        $mode = is_file($path) ? octdec($filesystem->getchmod($path)) : self::NEW_FILE_MODE;

        return $filesystem->put_contents($path, $contents, \is_int($mode) && $mode > 0 ? $mode : self::NEW_FILE_MODE);
    }

    public function delete(string $name): bool
    {
        $path = $this->pathFor($name);
        if ($path === null || !is_file($path)) {
            return $path !== null && self::filesystem() !== null;
        }

        return $this->isWritable($name) && (self::filesystem()?->delete($path, false, 'f') ?? false);
    }

    private function pathFor(string $name): ?string
    {
        return \in_array($name, $this->writable, true) ? rtrim($this->root, '/\\') . '/' . $name : null;
    }
}
