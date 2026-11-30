<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Manifest;

use AiBoost\V1\Core\Extensions\BuiltTrees;

defined('ABSPATH') or die;

final class Displacement
{
    private const RULE = [
        'AIBOOST_V1_DISPLACED_BY_LLMS_DESCRIPTION'   => ['org_description'],
    ];

    public static function noteKeyFor(string $settingKey): string
    {
        foreach (self::rule() as $noteKey => $keys) {
            if (\in_array($settingKey, $keys, true)) {
                return (string) $noteKey;
            }
        }

        return '';
    }

    /**
     * @phpstan-return array<string,string>
     */
    public static function all(): array
    {
        $out = [];
        foreach (self::rule() as $noteKey => $keys) {
            foreach ($keys as $key) {
                $out[$key] = (string) $noteKey;
            }
        }

        return $out;
    }

    /**
     * @phpstan-return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * @phpstan-return list<string>
     */
    public static function noteKeys(): array
    {
        return array_map('strval', array_keys(self::rule()));
    }

    /** @phpstan-return array<string,list<string>> */
    private static function rule(): array
    {
        $rule = self::RULE;
        foreach (BuiltTrees::answering(DisplacementTree::class) as $tree) {
            foreach ($tree->displacements() as $noteKey => $keys) {
                $rule[$noteKey] = [...($rule[$noteKey] ?? []), ...$keys];
            }
        }

        $at = array_flip(Registry::keys());
        uasort($rule, static fn (array $a, array $b): int => ($at[$a[0] ?? ''] ?? PHP_INT_MAX) <=> ($at[$b[0] ?? ''] ?? PHP_INT_MAX));

        return $rule;
    }
}
