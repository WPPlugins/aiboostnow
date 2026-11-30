<?php

/**
 * @package     AiBoost\V1\Core\Hold
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Hold;

use AiBoost\V1\Core\Box1\BusinessTypes;
use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Health\HealthRow;
use AiBoost\V1\Core\Manifest\Field;

defined('ABSPATH') or die;

final class Hold
{
    public const BASIC_TYPE = '@basic-type';

    public const SITE_TYPE = 'schema_type';

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param \Closure():bool $open
     * @phpstan-return array<string,mixed>
     */
    public static function published(array $settings, \Closure $open): array
    {
        $tree = self::tree();
        if ($tree !== null) {
            return $tree->published($settings, $open);
        }
        if (!is_scalar($settings[self::SITE_TYPE] ?? null)) {
            return $settings;
        }

        return array_merge($settings, [self::SITE_TYPE => BusinessTypes::narrowedToBasic((string) $settings[self::SITE_TYPE])]);
    }

    /**
     * @phpstan-param array<string,mixed> $incoming
     * @phpstan-param array<string,mixed> $current
     * @phpstan-param \Closure():bool $open
     * @phpstan-return list<string>
     */
    public static function heldBack(array $incoming, array $current, \Closure $open): array
    {
        return self::tree()?->heldBack($incoming, $current, $open) ?? [];
    }

    public static function keepsAsWritten(Field $field, string $asWritten): bool
    {
        return $field->key === self::SITE_TYPE && BusinessTypes::ofATreeNotBuilt($asWritten);
    }

    /** @phpstan-param \Closure(string):HoldRowPort $rowOf */
    public static function source(\Closure $rowOf): ?HoldSource
    {
        return self::tree()?->source($rowOf);
    }

    /** @phpstan-return list<string> */
    public static function healthRowIds(): array
    {
        return self::tree()?->healthRowIds() ?? [];
    }

    /** @phpstan-return list<HealthRow> */
    public static function healthRows(?HoldStanding $standing): array
    {
        return self::tree()?->healthRows($standing) ?? [];
    }

    private static function tree(): ?HoldTree
    {
        return BuiltTrees::answering(HoldTree::class)[0] ?? null;
    }
}
