<?php

/**
 * @package     AiBoost\V1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1;

defined('ABSPATH') or die;

final class Autoloader
{
    private const PREFIX = 'AiBoost\\V1\\';

    private const EXTENSIONS = 'Extensions';

    private const LAYERS = ['Core', 'Joomla', 'WordPress', self::EXTENSIONS];

    private const NAMES = 'Names.php';

    private const DEVELOPMENT_ADDONS = 'development-addons.php';

    private static bool $registered = false;

    /** @phpstan-var ?array<string,string> */
    private static ?array $extensions = null;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        spl_autoload_register(static function (string $class): void {
            if (!str_starts_with($class, self::PREFIX)) {
                return;
            }

            $relative = substr($class, strlen(self::PREFIX));
            $parts    = explode('\\', $relative, 3);
            $folder   = $parts[0] === self::EXTENSIONS && isset($parts[2]) ? (self::extensions()[$parts[1]] ?? null) : null;
            $path     = $folder === null
                ? __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php'
                : $folder . '/' . str_replace('\\', '/', $parts[2]) . '.php';

            if (is_file($path)) {
                require_once $path;
            }
        });
    }

    /** @phpstan-return array<string,string> */
    public static function extensions(): array
    {
        if (self::$extensions !== null) {
            return self::$extensions;
        }

        $found = [];
        foreach (self::foldersIn(__DIR__ . '/' . self::EXTENSIONS) as $folder) {
            if (is_file($folder . '/' . basename($folder) . 'Tree.php')) {
                $found[basename($folder)] = $folder;
            }
        }
        if (is_file(__DIR__ . '/' . self::DEVELOPMENT_ADDONS)) {
            $found = array_replace($found, (array) require __DIR__ . '/' . self::DEVELOPMENT_ADDONS);
        }
        ksort($found, SORT_STRING);

        return self::$extensions = $found;
    }

    /** @phpstan-return list<string> */
    public static function extensionTrees(): array
    {
        return array_map(
            static fn (string $name): string => self::PREFIX . self::EXTENSIONS . '\\' . $name . '\\' . $name . 'Tree',
            array_keys(self::extensions())
        );
    }

    /** @phpstan-return list<string> */
    public static function dockedTrees(): array
    {
        $found = [];
        foreach (self::foldersIn(__DIR__) as $parent) {
            if (basename($parent) === self::EXTENSIONS) {
                continue;
            }
            foreach (self::foldersIn($parent) as $folder) {
                $name = basename($folder);
                if (is_file($folder . '/' . $name . 'Tree.php') && is_file($folder . '/slice.php')) {
                    $found[] = self::PREFIX . basename($parent) . '\\' . $name . '\\' . $name . 'Tree';
                }
            }
        }

        return $found;
    }

    /** @phpstan-return list<string> */
    public static function standingNames(): array
    {
        $found = [];
        foreach (self::foldersIn(__DIR__) as $folder) {
            if (\in_array(basename($folder), self::LAYERS, true)) {
                continue;
            }
            foreach (self::filesIn($folder) as $file) {
                if (str_ends_with($file, self::NAMES)) {
                    $found[] = self::PREFIX . basename($folder) . '\\' . basename($file, '.php');
                }
            }
        }

        return $found;
    }

    /** @phpstan-return list<string> */
    private static function foldersIn(string $parent): array
    {
        return self::entriesIn($parent, true);
    }

    /** @phpstan-return list<string> */
    private static function filesIn(string $parent): array
    {
        return self::entriesIn($parent, false);
    }

    /** @phpstan-return list<string> */
    private static function entriesIn(string $parent, bool $folders): array
    {
        $found = [];
        try {
            foreach (new \FilesystemIterator($parent, \FilesystemIterator::SKIP_DOTS) as $entry) {
                if ($entry instanceof \SplFileInfo && ($folders ? $entry->isDir() : $entry->isFile())) {
                    $found[] = $parent . '/' . $entry->getFilename();
                }
            }
        } catch (\UnexpectedValueException $e) {
            return [];
        }
        sort($found, SORT_STRING);

        return $found;
    }
}
