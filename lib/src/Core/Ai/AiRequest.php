<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Extensions\ClaimedAddresses;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

final class AiRequest
{
    public const NONE     = 'none';
    public const LLMS     = 'llms';
    public const KEY_FILE = 'key-file';
    public const ASKED    = 'asked';

    public const FILE_LLMS = 'llms.txt';

    private function __construct(
        public readonly string $kind,
        public readonly string $file = ''
    ) {
    }

    /**
     * @param string $path        the raw request path, query string still attached is fine
     * @param string $basePath    the site's base path, e.g. '' or '/sub'
     * @param string $indexNowKey the configured IndexNow key, '' when there is none
     */
    public static function fromPath(string $path, string $basePath = '', string $indexNowKey = ''): self
    {
        $path = trim($path);
        if ($path === '') {
            return new self(self::NONE);
        }

        $qm = strpos($path, '?');
        if ($qm !== false) {
            $path = substr($path, 0, $qm);
        }

        $basePath = trim($basePath);
        if ($basePath !== '' && $basePath !== '/') {
            $basePath = '/' . trim($basePath, '/');
            if (!str_starts_with($path, $basePath . '/') && $path !== $basePath) {
                return new self(self::NONE);
            }
            $path = substr($path, \strlen($basePath));
        }

        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
            return new self(self::NONE);
        }

        $rest = substr($path, 1);

        if (!str_contains($rest, '/')) {
            if ($rest === self::FILE_LLMS) {
                return new self(self::LLMS);
            }
            if ($indexNowKey !== '' && \hash_equals($indexNowKey . '.txt', $rest)) {
                return new self(self::KEY_FILE);
            }
        }

        return $rest === '' ? new self(self::NONE) : new self(self::ASKED, $rest);
    }

    public function isAiFile(): bool
    {
        return $this->kind === self::LLMS || $this->kind === self::KEY_FILE;
    }

    public function isAnsweredIn(ExtensionSlots $extensions): bool
    {
        return $this->kind === self::ASKED && ClaimedAddresses::anyOf($extensions->ports(AiCopiesPort::class), $this->file);
    }
}
