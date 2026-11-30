<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

use AiBoost\V1\Core\Health\Artefacts;
use AiBoost\V1\Core\Health\HealthRows;
use AiBoost\V1\Core\Host\HostFacts;
use AiBoost\V1\Core\Log\ErrorLogPort;
use AiBoost\V1\Core\Log\LogEntry;
use AiBoost\V1\Core\Log\Severity;

defined('ABSPATH') or die;

final class FileSetAside
{
    public const ROOT_UNREAD = 'root';

    private const ADDRESSES = [
        Artefacts::SITEMAP => 'sitemap.xml',
        Artefacts::LLMS    => 'llms.txt',
    ];

    private const SWITCHES = [
        'sitemap.xml' => 'enable_sitemap',
        'llms.txt'    => 'enable_llms',
    ];

    public function __construct(
        private readonly SetAsideFilesPort $files,
        private readonly ErrorLogPort $log,
        private readonly bool $logOn,
        private readonly int $now
    ) {
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return array<string,mixed>
     */
    public function setAside(string $name, array $settings): array
    {
        if (!isset(self::SWITCHES[$name])) {
            return ['ok' => false, 'reason' => 'screen'];
        }
        if (!HealthRows::isOn($settings, self::SWITCHES[$name])) {
            return ['ok' => false, 'reason' => 'off'];
        }
        if ($this->files->names() === null) {
            return ['ok' => false, 'reason' => self::ROOT_UNREAD];
        }
        if (!$this->files->isFile($name)) {
            return ['ok' => false, 'reason' => 'nofile'];
        }
        $copy = self::copyName($name, $this->now);

        return $this->renamed($name, $copy, $name) ? ['ok' => true, 'file' => $name, 'copy' => $copy] : ['ok' => false, 'reason' => 'rename'];
    }

    /** @phpstan-return array<string,mixed> */
    public function putBack(string $name): array
    {
        if (!isset(self::SWITCHES[$name])) {
            return ['ok' => false, 'reason' => 'screen'];
        }
        $copy = self::newestCopy($this->files, $name);
        if ($copy === null) {
            return ['ok' => false, 'reason' => self::ROOT_UNREAD];
        }
        if ($copy === '') {
            return ['ok' => false, 'reason' => 'nocopy'];
        }
        if ($this->files->isFile($name)) {
            return ['ok' => false, 'reason' => 'taken'];
        }

        return $this->renamed($copy, $name, $name) ? ['ok' => true, 'file' => $name, 'copy' => $copy] : ['ok' => false, 'reason' => 'rename'];
    }

    /** @phpstan-return list<string> the addresses a file in the site's root holds */
    public static function heldIn(SetAsideFilesPort $files): array
    {
        return array_values(array_filter(self::ADDRESSES, $files->isFile(...)));
    }

    public static function addressOf(string $artefact): string
    {
        return self::ADDRESSES[$artefact] ?? '';
    }

    /** @phpstan-return string|null the newest copy the first task set aside of the file at this address, '' when there is none, null when the root cannot be listed */
    public static function newestCopy(SetAsideFilesPort $files, string $name): ?string
    {
        $names = $files->names();
        if ($names === null) {
            return null;
        }
        $copies = array_values(array_filter($names, static fn (string $candidate): bool => self::isCopyOf($candidate, $name)));
        rsort($copies, SORT_STRING);

        return $copies[0] ?? '';
    }

    public static function mayBeNamed(string $name): bool
    {
        foreach (array_keys(self::SWITCHES) as $address) {
            if ($name === $address || self::isCopyOf($name, $address)) {
                return true;
            }
        }

        return false;
    }

    private function renamed(string $from, string $to, string $address): bool
    {
        if ($this->files->rename($from, $to)) {
            return true;
        }
        if ($this->logOn) {
            try {
                $this->log->write(LogEntry::of(
                    Severity::ERROR,
                    HostFacts::signingName() . ' could not rename ' . $from . ' to ' . $to . ': the server refused.',
                    [],
                    'files:' . $address
                ));
            } catch (\Throwable) {
            }
        }

        return false;
    }

    private static function isCopyOf(string $candidate, string $address): bool
    {
        $dot = (int) strrpos($address, '.');

        return preg_match(
            '/\A' . preg_quote(substr($address, 0, $dot), '/') . '\.set-aside-\d{4}-\d{2}-\d{2}-\d{6}' . preg_quote(substr($address, $dot), '/') . '\z/',
            $candidate
        ) === 1;
    }

    private static function copyName(string $name, int $at): string
    {
        $dot = (int) strrpos($name, '.');

        return substr($name, 0, $dot) . '.set-aside-' . gmdate('Y-m-d-His', $at) . substr($name, $dot);
    }
}
