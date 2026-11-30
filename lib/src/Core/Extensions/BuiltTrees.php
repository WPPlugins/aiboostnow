<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

use AiBoost\V1\Autoloader;
use AiBoost\V1\Core\Host\HostFacts;
use AiBoost\V1\Core\Host\HostTrait;

defined('ABSPATH') or die;

final class BuiltTrees
{
    /** @phpstan-var array<string,list<DockedTree>> the trees built, by the traits of the host they were built for */
    private static array $all = [];

    /** @phpstan-var ?list<object> */
    private static ?array $standing = null;

    /** @phpstan-return list<DockedTree> */
    public static function all(): array
    {
        $traits = HostFacts::traits();
        $held   = HostTrait::signature($traits);
        if (isset(self::$all[$held])) {
            return self::$all[$held];
        }

        $trees = [];
        foreach ([...Autoloader::dockedTrees(), ...Autoloader::extensionTrees()] as $class) {
            if (class_exists($class) && is_a($class, DockedTree::class, true) && self::holdsOn($class, $traits)) {
                $trees[] = new $class();
            }
        }

        return self::$all[$held] = self::inGroupOrder($trees);
    }

    /**
     * @phpstan-param class-string $class
     * @phpstan-param list<HostTrait> $traits
     */
    public static function holdsOn(string $class, array $traits): bool
    {
        if (!is_a($class, HostBoundTree::class, true)) {
            return true;
        }

        return \in_array((new $class())->hostTrait(), $traits, true);
    }

    /** @phpstan-return list<DockedTree> */
    public static function dockedGroups(): array
    {
        return array_values(array_filter(self::all(), static fn (DockedTree $tree): bool => !$tree instanceof ExtensionTree));
    }

    /**
     * @phpstan-template T of object
     * @phpstan-param class-string<T> $question
     * @phpstan-return list<T>
     */
    public static function answering(string $question): array
    {
        return array_values(array_filter([...self::all(), ...self::standing()], static fn (object $tree): bool => $tree instanceof $question));
    }

    /** @phpstan-return list<object> */
    private static function standing(): array
    {
        if (self::$standing !== null) {
            return self::$standing;
        }

        $found = [];
        foreach (Autoloader::standingNames() as $class) {
            if (class_exists($class)) {
                $found[] = new $class();
            }
        }

        return self::$standing = $found;
    }

    /**
     * @phpstan-param list<DockedTree> $trees
     * @phpstan-return list<DockedTree>
     */
    public static function inGroupOrder(array $trees): array
    {
        $follows = [];
        foreach ($trees as $tree) {
            $follows[$tree->group()] ??= $tree->follows();
        }

        $order = [];
        foreach ($follows as $group => $before) {
            if ($before !== '' && isset($follows[$before])) {
                continue;
            }
            for ($next = $group; \is_string($next) && !\in_array($next, $order, true); $next = array_search($next, $follows, true)) {
                $order[] = $next;
            }
        }
        $order = [...$order, ...array_diff(array_keys($follows), $order)];
        $rank  = array_flip($order);

        usort($trees, static fn (DockedTree $a, DockedTree $b): int => $rank[$a->group()] <=> $rank[$b->group()]);

        return $trees;
    }
}
