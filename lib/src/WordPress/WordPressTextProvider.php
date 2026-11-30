<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class WordPressTextProvider implements TextProviderPort
{
    /** @phpstan-var ?array<string,string> */
    private ?array $strings = null;

    public function __construct(private readonly string $folder)
    {
    }

    public function translate(string $key, array $params = []): string
    {
        $value = $this->strings()[$key] ?? $key;
        foreach ($params as $name => $replacement) {
            $value = str_replace('{' . $name . '}', (string) $replacement, $value);
        }

        return $value;
    }

    public function has(string $key): bool
    {
        return isset($this->strings()[$key]);
    }

    /** @phpstan-return array<string,string> */
    private function strings(): array
    {
        if ($this->strings !== null) {
            return $this->strings;
        }
        $this->strings = [];
        $files         = is_dir($this->folder) ? (scandir($this->folder) ?: []) : [];
        usort($files, static fn (string $a, string $b): int => [self::isJoomlas($b), $a] <=> [self::isJoomlas($a), $b]);
        foreach ($files as $file) {
            if (str_ends_with($file, '.json')) {
                $this->strings = array_merge($this->strings, self::jsonStrings($this->folder . '/' . $file));
                continue;
            }
            if (!str_ends_with($file, '.ini')) {
                continue;
            }
            foreach (file($this->folder . '/' . $file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (preg_match('/^\s*([A-Za-z0-9_.\-]+)\s*=\s*"(.*)"\s*$/', $line, $m) === 1) {
                    $this->strings[$m[1]] = str_replace(['"_QQ_"', '\\"'], '"', $m[2]);
                }
            }
        }

        return $this->strings;
    }

    /** @phpstan-return array<string,string> */
    private static function jsonStrings(string $path): array
    {
        $strings = [];
        $decoded = json_decode((string) file_get_contents($path), true);
        foreach (is_array($decoded) ? $decoded : [] as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $strings[$key] = $value;
            }
        }

        return $strings;
    }

    private static function isJoomlas(string $file): bool
    {
        return preg_match('/^(com|plg|mod)_/', $file) === 1;
    }
}
