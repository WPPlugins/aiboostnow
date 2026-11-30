<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Served\FileSetAside;
use AiBoost\V1\Core\Served\SetAsideFilesPort;

defined('ABSPATH') or die;

final class WordPressSetAsideFilesInTheSiteRoot implements SetAsideFilesPort
{
    private readonly string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/\\');
    }

    public function isFile(string $name): bool
    {
        return FileSetAside::mayBeNamed($name) && is_file($this->root . '/' . $name);
    }

    public function names(): ?array
    {
        $entries = is_dir($this->root) && is_readable($this->root) ? scandir($this->root) : false;
        if (!\is_array($entries)) {
            return null;
        }
        $names = array_values(array_filter($entries, FileSetAside::mayBeNamed(...)));
        sort($names, SORT_STRING);

        return $names;
    }

    public function rename(string $from, string $to): bool
    {
        $source     = $this->root . '/' . $from;
        $target     = $this->root . '/' . $to;
        $filesystem = WordPressFilesInTheSiteRoot::filesystem();
        if ($filesystem === null || !FileSetAside::mayBeNamed($from) || !FileSetAside::mayBeNamed($to) || !is_file($source) || file_exists($target) || is_link($target)) {
            return false;
        }

        return $filesystem->move($source, $target, false);
    }
}
