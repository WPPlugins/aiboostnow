<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class SiteReach
{
    public const ROBOTS_UNREAD_KEY = 'COM_AIBOOST_SITE_REACH_ROBOTS_UNREAD';

    public const NO_CONTENT_KEY = 'COM_AIBOOST_SITE_REACH_SEF_OFF';

    public const PLAIN_ADDRESSES_KEY = 'COM_AIBOOST_SITE_REACH_PLAIN_ADDRESSES';

    private function __construct(
        private readonly string $subFolder,
        private readonly bool $listsNoContent,
        private readonly string $rootRobotsLines,
        private readonly bool $plainAddresses = false
    ) {
    }

    public static function root(): self
    {
        return new self('', false, '');
    }

    public static function of(string $basePath, bool $sef, ?string $robotsFile, bool $plainAddresses = false): self
    {
        $subFolder = rtrim(trim($basePath), '/');
        if ($subFolder !== '' && !str_starts_with($subFolder, '/')) {
            $subFolder = '/' . $subFolder;
        }

        return new self($subFolder, !$sef, $subFolder === '' ? '' : self::narrowed((string) $robotsFile, $subFolder), $plainAddresses);
    }

    public function robotsUnread(): bool
    {
        return $this->subFolder !== '';
    }

    public function listsNoContent(): bool
    {
        return $this->listsNoContent;
    }

    public function plainAddresses(): bool
    {
        return $this->plainAddresses;
    }

    public function rootRobotsLines(): string
    {
        return $this->rootRobotsLines;
    }

    /** @phpstan-return array{robotsUnread:bool,listsNoContent:bool,rootRobotsLines:string} */
    public function toArray(): array
    {
        return [
            'robotsUnread'    => $this->robotsUnread(),
            'listsNoContent'  => $this->listsNoContent(),
            'rootRobotsLines' => $this->rootRobotsLines,
        ];
    }

    private static function narrowed(string $file, string $subFolder): string
    {
        $block = (string) ManagedBlock::ours($file);
        if ($block === '') {
            return '';
        }

        $lines = preg_split('/\r\n|\r|\n/', rtrim($block)) ?: [];
        foreach ($lines as $i => $line) {
            if (preg_match('/^(\s*Disallow\s*:\s*)\/\s*$/i', $line, $m) === 1) {
                $lines[$i] = rtrim($m[1]) . ' ' . $subFolder . '/';
            }
        }

        return implode("\n", $lines) . "\n";
    }
}
