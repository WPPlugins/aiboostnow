<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Manifest;

defined('ABSPATH') or die;

final class RetiredSettingKeys
{
    public const FILE = __DIR__ . '/retired-setting-keys.json';

    /** @var array<string,string>|null */
    private static ?array $retired = null;

    /** @phpstan-return array<string,string> */
    public static function all(): array
    {
        if (self::$retired === null) {
            $read    = is_file(self::FILE) ? json_decode((string) file_get_contents(self::FILE), true) : null;
            $listed  = \is_array($read) && \is_array($read['retired'] ?? null) ? $read['retired'] : [];
            $retired = [];
            foreach ($listed as $key => $version) {
                if (\is_string($version) && $version !== '') {
                    $retired[(string) $key] = $version;
                }
            }
            self::$retired = $retired;
        }

        return self::$retired;
    }

    public static function retiredIn(string $key): ?string
    {
        return self::all()[$key] ?? null;
    }
}
