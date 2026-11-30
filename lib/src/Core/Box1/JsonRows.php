<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

defined('ABSPATH') or die;

final class JsonRows
{
    public const MAX_ROWS = 50;

    public const MAX_BYTES = 262_144;

    /**
     * @param  mixed $raw the settings value, whatever the blob happens to hold
     * @return list<array<string,mixed>>
     */
    public static function listOf(mixed $raw): array
    {
        if (!self::readable($raw)) {
            return [];
        }

        $decoded = json_decode(trim((string) $raw), true);
        if (!\is_array($decoded)) {
            return [];
        }

        $rows = [];
        foreach ($decoded as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $rows[] = $row;
            if (\count($rows) >= self::MAX_ROWS) {
                break;
            }
        }

        return $rows;
    }

    /**
     * @return array<string,string>
     */
    public static function mapOf(mixed $raw): array
    {
        if (!self::readable($raw)) {
            return [];
        }

        $decoded = json_decode(trim((string) $raw), true);
        if (!\is_array($decoded)) {
            return [];
        }

        if (array_is_list($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $key => $value) {
            if (!\is_string($value)) {
                continue;
            }
            $key = trim((string) $key);
            if ($key === '' || trim($value) === '') {
                continue;
            }
            $out[$key] = trim($value);
            if (\count($out) >= self::MAX_ROWS) {
                break;
            }
        }

        return $out;
    }

    private static function readable(mixed $raw): bool
    {
        return \is_string($raw) && trim($raw) !== '' && \strlen($raw) <= self::MAX_BYTES;
    }

    /**
     * @param array<string,mixed> $row
     * @param string              ...$names the field name and its accepted aliases,
     */
    public static function text(array $row, string ...$names): string
    {
        foreach ($names as $name) {
            $value = $row[$name] ?? null;
            if (\is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return '';
    }
}
