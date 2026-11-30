<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

use AiBoost\V1\Core\Extensions\BuiltTrees;

defined('ABSPATH') or die;

final class GuardedKeys
{
    /** @phpstan-param array<array-key,mixed> $submitted key => value */
    public static function touchedBy(array $submitted): bool
    {
        foreach (BuiltTrees::answering(GuardedKeysTree::class) as $tree) {
            if (self::touches($tree, $submitted)) {
                return true;
            }
        }

        return false;
    }

    /** @phpstan-param array<array-key,mixed> $submitted key => value */
    public static function heldBy(array $submitted): bool
    {
        foreach (BuiltTrees::answering(HeldKeysTree::class) as $tree) {
            foreach ($tree->heldKeys() as $key) {
                if (\array_key_exists($key, $submitted)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @phpstan-param array<array-key,mixed> $submitted key => value */
    public static function mustRefuse(array $submitted, AskerPort $asker): bool
    {
        foreach (BuiltTrees::answering(GuardedKeysTree::class) as $tree) {
            if (self::touches($tree, $submitted) && !$asker->may($tree->right())) {
                return true;
            }
        }

        return false;
    }

    /** @phpstan-param array<array-key,mixed> $submitted */
    private static function touches(GuardedKeysTree $tree, array $submitted): bool
    {
        foreach ($tree->guardedKeys() as $key) {
            if (\array_key_exists($key, $submitted)) {
                return true;
            }
        }

        return false;
    }
}
