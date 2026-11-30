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
use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

final class ExtensionCatalogue
{
    /** @phpstan-return list<ExtensionDescriptor> */
    public static function all(): array
    {
        static $all = [];

        $traits = HostFacts::traits();

        return $all[HostTrait::signature($traits)] ??= array_map(static fn (ExtensionTree $tree): ExtensionDescriptor => new ExtensionDescriptor(
            id: $tree->id(),
            setting: (string) array_key_first($tree->offValues()),
            nameKey: $tree->nameKey(),
            options: $tree->settings(),
            dock: $tree::class,
            endpoints: $tree->endpoints(),
            reasons: $tree->suggestedBecause(),
            reads: $tree->tasksThatOnlyRead(),
            helpTopics: $tree->helpTopics(),
        ), self::trees($traits));
    }

    /**
     * @phpstan-param list<HostTrait> $traits
     * @phpstan-return list<ExtensionTree>
     */
    private static function trees(array $traits): array
    {
        $trees = [];
        foreach (Autoloader::extensionTrees() as $class) {
            if (class_exists($class) && is_a($class, ExtensionTree::class, true) && BuiltTrees::holdsOn($class, $traits)) {
                $trees[] = new $class();
            }
        }

        return $trees;
    }

    /** @phpstan-return array<string,string> help topic => the language key that heads it, of every extension */
    public static function helpTopics(): array
    {
        return array_merge(...array_map(static fn (ExtensionDescriptor $e): array => $e->helpTopics, self::all()));
    }

    /** @phpstan-return list<string> the admin tasks of every extension that only read */
    public static function tasksThatOnlyRead(): array
    {
        return array_merge(...array_map(static fn (ExtensionDescriptor $e): array => $e->reads, self::all()));
    }

    /** @phpstan-return list<string> the admin tasks of every extension that may write */
    public static function tasksThatMayWrite(): array
    {
        $writes = [];
        foreach (self::all() as $extension) {
            foreach ($extension->endpoints as $task) {
                if (!\in_array($task, $extension->reads, true)) {
                    $writes[] = $task;
                }
            }
        }

        return $writes;
    }

    public static function find(string $id): ?ExtensionDescriptor
    {
        foreach (self::all() as $extension) {
            if ($extension->id === $id) {
                return $extension;
            }
        }

        return null;
    }

    /** @phpstan-return list<string> the name and the sentence of each extension, under the keys the admin builds from its id */
    public static function rowKeys(): array
    {
        $keys = [];
        foreach (self::ids() as $id) {
            $stem   = 'COM_AIBOOST_EXTENSIONS_' . strtoupper($id);
            $keys[] = $stem . '_NAME';
            $keys[] = $stem . '_DESC';
        }

        return $keys;
    }

    /** @phpstan-return array<string,class-string<Extension>> extension id => the class that docks it */
    public static function docks(): array
    {
        return array_column(self::all(), 'dock', 'id');
    }

    /** @phpstan-return array<string,string> extension id => its switch setting, for the admin's bootstrap */
    public static function switches(): array
    {
        return array_column(self::all(), 'setting', 'id');
    }

    /** @phpstan-return list<string> */
    public static function ids(): array
    {
        return array_column(self::all(), 'id');
    }

    public static function settingKey(string $id): string
    {
        return self::find($id)->setting ?? '';
    }

    /** @phpstan-return list<string> */
    public static function settingKeys(): array
    {
        return array_values(self::switches());
    }

    /** @phpstan-return list<string> */
    public static function optionKeys(string $id): array
    {
        return self::find($id)->options ?? [];
    }

    /** @phpstan-return list<string> */
    public static function allOptionKeys(): array
    {
        return array_merge(...array_map(self::optionKeys(...), self::ids()));
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return array<string,string> option key => the stored value, or its default when the setting offers no such value
     */
    public static function optionValues(array $settings, string $id): array
    {
        $out = [];
        foreach (self::optionKeys($id) as $key) {
            $field     = Registry::find($key);
            $stored    = is_scalar($settings[$key] ?? null) ? (string) $settings[$key] : '';
            $value     = $stored === '' ? '' : ($field?->coerce($stored) ?? '');
            $out[$key] = $value === '' ? (string) $field?->default : $value;
        }

        return $out;
    }

    /**
     * @phpstan-param \Closure(string):bool $loads whether a class loads, `class_exists` on a site
     * @phpstan-return array<string,array<string,string>> extension id => what it does => the admin task that does it, for a built extension
     */
    public static function endpoints(\Closure $loads): array
    {
        $out = [];
        foreach (self::all() as $extension) {
            if ($extension->endpoints !== [] && $loads($extension->dock)) {
                $out[$extension->id] = $extension->endpoints;
            }
        }

        return $out;
    }

    /** @phpstan-param array<string,mixed> $settings */
    public static function isSwitchedOn(array $settings, string $id): bool
    {
        $key = self::settingKey($id);

        return $key !== '' && is_scalar($settings[$key] ?? null) && (string) $settings[$key] === '1';
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param string $reason
     * @phpstan-return bool
     */
    public static function isAnySwitchedOnFor(array $settings, string $reason): bool
    {
        foreach (self::all() as $extension) {
            if (\in_array($reason, $extension->reasons, true) && self::isSwitchedOn($settings, $extension->id)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param \Closure(string):bool $loads whether a class loads, `class_exists` on a site
     */
    public static function isBuiltAndSwitchedOn(array $settings, string $id, \Closure $loads): bool
    {
        $extension = self::find($id);

        return $extension !== null && $loads($extension->dock) && self::isSwitchedOn($settings, $id);
    }

    /**
     * @phpstan-param array<string,mixed> $stored the owner's stored choices, never the published ones
     * @phpstan-param \Closure(string):bool $loads whether a class loads, `class_exists` on a site
     * @phpstan-return array<string,array{built:bool,switchedOn:bool,allowed:bool,options:array<string,string>}>
     */
    public static function states(array $stored, bool $allowed, \Closure $loads): array
    {
        $out = [];
        foreach (self::all() as $extension) {
            $out[$extension->id] = [
                'built'      => $loads($extension->dock),
                'switchedOn' => self::isSwitchedOn($stored, $extension->id),
                'allowed'    => $allowed,
                'options'    => self::optionValues($stored, $extension->id),
            ];
        }

        return $out;
    }
}
