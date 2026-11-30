<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Manifest;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Extensions\DockedTree;
use AiBoost\V1\Core\Host\HostFacts;
use AiBoost\V1\Core\Host\HostTrait;

defined('ABSPATH') or die;

final class Registry
{
    public const SLICES = ['core', 'box0', 'box1', 'box2', 'box4', 'robots', 'sitemap', 'ai', 'pages'];

    /** @var array<string,list<Field>> every field Core and the trees built for a host declare, by that host's traits */
    private static array $cache = [];

    /** @var array<string,list<Field>> */
    private static array $held = [];

    /**
     * @return list<Field>
     */
    public static function all(): array
    {
        $traits = HostFacts::traits();

        return self::$held[self::signature($traits)] ??= self::heldOn(self::declaredWithTrees(), $traits);
    }

    /**
     * @phpstan-param list<Field> $fields
     * @phpstan-param list<DockedTree> $trees
     * @phpstan-return list<Field>
     */
    public static function withTrees(array $fields, array $trees): array
    {
        $fromTree = [];
        foreach ($trees as $tree) {
            foreach ($tree->slice() as $raw) {
                $keys = array_map(static fn (Field $f): string => $f->key, $fields);
                if (isset($raw['fills'])) {
                    $fields = self::filled($fields, $keys, $raw, $tree);
                    continue;
                }
                $field = Field::fromArray($raw);
                if (\in_array($field->key, $keys, true)) {
                    throw new \DomainException('Duplicate manifest key "' . $field->key . '" (the ' . $tree->group() . ' tree and an earlier slice)');
                }
                $at = array_search((string) ($raw['follows'] ?? ''), $keys, true);
                if ($at === false) {
                    throw new \DomainException('Manifest field "' . $field->key . '" follows "' . (string) ($raw['follows'] ?? '') . '", which neither Core nor its own tree declares');
                }
                for ($at++; isset($fields[$at]) && isset($fromTree[$fields[$at]->key]); $at++) {
                }
                array_splice($fields, $at, 0, [$field]);
                $fromTree[$field->key] = true;
            }
        }

        return $fields;
    }

    public static function has(string $key): bool
    {
        return self::find($key) !== null;
    }

    public static function declaresOnAnyHost(string $key): bool
    {
        foreach (self::declaredWithTrees() as $field) {
            if ($field->key === $key) {
                return true;
            }
        }

        return false;
    }

    public static function find(string $key): ?Field
    {
        foreach (self::all() as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_map(static fn (Field $f): string => $f->key, self::all());
    }

    public static function reset(): void
    {
        self::$cache = [];
        self::$held  = [];
    }

    /** @phpstan-return list<Field> */
    private static function declaredWithTrees(): array
    {
        return self::$cache[self::signature(HostFacts::traits())] ??= self::withTrees(self::declared(), BuiltTrees::all());
    }

    /**
     * @phpstan-param list<Field> $fields
     * @phpstan-param list<HostTrait> $traits
     * @phpstan-return list<Field>
     */
    private static function heldOn(array $fields, array $traits): array
    {
        return array_values(array_map(
            static fn (Field $field): Field => $field->on($traits),
            array_filter($fields, static fn (Field $field): bool => $field->holdsOn($traits))
        ));
    }

    /** @phpstan-param list<HostTrait> $traits */
    private static function signature(array $traits): string
    {
        $values = array_map(static fn (HostTrait $trait): string => $trait->value, $traits);
        sort($values);

        return implode(' ', $values);
    }

    /**
     * @phpstan-param list<Field> $fields
     * @phpstan-param list<string> $keys
     * @phpstan-param array<string,mixed> $raw
     * @phpstan-return list<Field>
     */
    private static function filled(array $fields, array $keys, array $raw, DockedTree $tree): array
    {
        $at    = array_search((string) ($raw['key'] ?? ''), $keys, true);
        $fills = \is_array($raw['fills']) ? $raw['fills'] : [];
        if ($at === false || $fills === []) {
            throw new \DomainException('The ' . $tree->group() . ' tree fills "' . (string) ($raw['key'] ?? '') . '", which no slice before it declares');
        }
        $properties = get_object_vars($fields[$at]);
        foreach ($fills as $property => $value) {
            if (!\array_key_exists($property, $properties) || ($properties[$property] !== null && $properties[$property] !== '')) {
                throw new \DomainException('The ' . $tree->group() . ' tree fills "' . $property . '" of "' . $raw['key'] . '", which is not an empty property of it');
            }
            $properties[$property] = $value;
        }
        $fields[$at] = new Field(...$properties);

        return $fields;
    }

    /** @phpstan-return list<Field> */
    public static function core(): array
    {
        return self::heldOn(self::declared(), HostFacts::traits());
    }

    /** @phpstan-return list<Field> */
    private static function declared(): array
    {
        $fields = [];
        $seen   = [];

        foreach (self::SLICES as $slice) {
            foreach (self::loadSlice($slice) as $raw) {
                $field = Field::fromArray($raw);
                if (isset($seen[$field->key])) {
                    throw new \DomainException(
                        'Duplicate manifest key "' . $field->key . '" (slices ' . $seen[$field->key] . ' and ' . $slice . ')'
                    );
                }
                $seen[$field->key] = $slice;
                $fields[]          = $field;
            }
        }

        return $fields;
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function loadSlice(string $name): array
    {
        $path = __DIR__ . '/slices/' . $name . '.php';
        if (!is_readable($path)) {
            throw new \RuntimeException('Manifest slice not readable: ' . $path);
        }

        $entries = require $path;
        if (!\is_array($entries)) {
            throw new \RuntimeException('Manifest slice did not return an array: ' . $path);
        }

        /** @var list<array<string,mixed>> $entries */
        return array_values($entries);
    }
}
