<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

use AiBoost\V1\Core\Cms\ApplicationPort;

defined('ABSPATH') or die;

final class ExtensionPoint
{
    /**
     * @phpstan-param array<string,mixed> $settings the values the site publishes, not the stored ones, so a switch held off reads as off
     * @phpstan-param array<string,\Closure():?Extension> $extensions id => how to build it, in binding order; null when this install cannot
     * @phpstan-param list<DockedTree> $trees
     * @phpstan-param array<class-string,\Closure():object> $host
     */
    public static function bind(array $settings, array $extensions, ApplicationPort $application, array $trees = [], array $host = []): ExtensionSlots
    {
        $switchedOn = array_filter($extensions, static fn (string $id): bool => ExtensionCatalogue::isSwitchedOn($settings, $id), ARRAY_FILTER_USE_KEY);

        $slots = self::docked($switchedOn, $application, static fn (string $id): array => ExtensionCatalogue::optionValues($settings, $id), $host);
        foreach ($trees as $tree) {
            $options = [];
            foreach ($tree->settings() as $key) {
                $options[$key] = is_scalar($settings[$key] ?? null) ? (string) $settings[$key] : '';
            }
            $tree->dock(new Dock($slots, $tree->group(), $application, $options, $host));
        }

        return $slots;
    }

    /**
     * @phpstan-param array<string,\Closure():?Extension> $extensions
     * @phpstan-param array<class-string,\Closure():object> $host
     */
    public static function bindAll(array $extensions, ApplicationPort $application, array $host = []): ExtensionSlots
    {
        return self::docked($extensions, $application, static fn (string $id): array => [], $host);
    }

    /**
     * @phpstan-param ?array<string,string> $docks extension id => its dock class; the catalogue's when null
     * @phpstan-return array<string,\Closure():?Extension> each extension this install builds, null where its class does not load
     */
    public static function builders(?array $docks = null): array
    {
        $build = [];
        foreach ($docks ?? ExtensionCatalogue::docks() as $id => $class) {
            $build[$id] = static function () use ($class): ?Extension {
                if (!class_exists($class) || !is_a($class, Extension::class, true)) {
                    return null;
                }

                return new $class();
            };
        }

        return $build;
    }

    /**
     * @phpstan-param array<string,\Closure():?Extension> $extensions
     * @phpstan-param \Closure(string):array<string,string> $options
     * @phpstan-param array<class-string,\Closure():object> $host
     */
    private static function docked(array $extensions, ApplicationPort $application, \Closure $options, array $host = []): ExtensionSlots
    {
        $slots = new ExtensionSlots();

        foreach ($extensions as $id => $build) {
            $build()?->dock(new Dock($slots, $id, $application, $options($id), $host));
        }

        return $slots;
    }
}
