<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\BuiltTrees;

defined('ABSPATH') or die;

final class HealthTrees
{
    /** @phpstan-param array<string,mixed> $settings */
    public static function switchedOn(array $settings, string $asked): bool
    {
        foreach (BuiltTrees::answering(HealthTree::class) as $tree) {
            $key = $tree->healthSwitches()[$asked] ?? '';
            if ($key !== '' && HealthRows::isOn($settings, $key)) {
                return true;
            }
        }

        return false;
    }

    public static function address(string $asked): string
    {
        foreach (BuiltTrees::answering(HealthAddressTree::class) as $tree) {
            $path = $tree->healthAddresses()[$asked] ?? '';
            if ($path !== '') {
                return $path;
            }
        }

        return '';
    }

    /** @phpstan-return list<HealthCheck> */
    public static function checks(string $group): array
    {
        $checks = [];
        foreach (BuiltTrees::answering(HealthTree::class) as $tree) {
            array_push($checks, ...($tree->healthChecks()[$group] ?? []));
        }

        return $checks;
    }
}
