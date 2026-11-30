<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Extensions\BuiltTrees;

defined('ABSPATH') or die;

final class BusinessTypes
{
    public const DEFAULT_TYPE = 'Organization';

    public const BASIC = ['Organization', 'LocalBusiness'];

    private const GENERIC = 'generic';

    private const REST_OF_AN_UNKNOWN_TYPE = 'LocalBusiness';

    private const NO_PLACE_BECAUSE_SCHEMA_ORG_BASES_THEM_ON_ORGANIZATION = ['Organization'];

    /**
     * @var array<string, array{0:string,1:string}>
     */
    private const TYPES = [
        'Organization'  => ['Organization', self::GENERIC],
        'LocalBusiness' => ['LocalBusiness', self::GENERIC],
    ];

    /** @phpstan-return array<string, array{0:string,1:string}> */
    private static function types(): array
    {
        $types = self::TYPES;
        foreach (self::trees() as $tree) {
            $types += $tree->businessTypes();
        }

        return $types;
    }

    /** @phpstan-return list<BusinessTypesTree> */
    private static function trees(): array
    {
        return BuiltTrees::answering(BusinessTypesTree::class);
    }

    /** @phpstan-return list<string> */
    public static function groups(): array
    {
        $groups = [self::GENERIC];
        foreach (self::trees() as $tree) {
            $groups = [...$groups, ...$tree->businessGroups()];
        }

        return array_values(array_unique($groups));
    }

    public static function takesOrganisationFacts(string $type): bool
    {
        foreach (self::trees() as $tree) {
            if (\in_array(trim($type), $tree->typesWithoutOrganisationFacts(), true)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> every publishable type, in screen order */
    public static function all(): array
    {
        return array_keys(self::types());
    }

    public static function has(string $type): bool
    {
        return isset(self::types()[trim($type)]);
    }

    public static function baseTypeOf(string $type): string
    {
        return self::types()[trim($type)][0] ?? self::DEFAULT_TYPE;
    }

    public static function narrowedToBasic(string $stored): string
    {
        if (trim($stored) === '') {
            return $stored;
        }
        $type = self::known($stored);
        if ($type === null) {
            return self::trees() === [] ? self::REST_OF_AN_UNKNOWN_TYPE : $stored;
        }

        return \in_array($type, self::BASIC, true) ? $stored : self::baseTypeOf($type);
    }

    public static function ofATreeNotBuilt(string $stored): bool
    {
        return trim($stored) !== '' && self::known($stored) === null && self::trees() === [];
    }

    public static function groupOf(string $type): string
    {
        return self::types()[trim($type)][1] ?? self::GENERIC;
    }

    /** @return list<string> every type in one group, in screen order */
    public static function inGroup(string $group): array
    {
        $out = [];
        foreach (self::types() as $type => [, $inGroup]) {
            if ($inGroup === trim($group)) {
                $out[] = $type;
            }
        }

        return $out;
    }

    public static function isLocalBusiness(string $type): bool
    {
        return self::baseTypeOf($type) === 'LocalBusiness';
    }

    public static function hasPlace(string $type): bool
    {
        $type    = trim($type);
        $noPlace = self::NO_PLACE_BECAUSE_SCHEMA_ORG_BASES_THEM_ON_ORGANIZATION;
        foreach (self::trees() as $tree) {
            $noPlace = [...$noPlace, ...$tree->typesWithNoPlace()];
        }

        return !\in_array($type, $noPlace, true) && isset(self::types()[$type]);
    }

    public static function resolve(string $stored): string
    {
        return self::known($stored) ?? self::DEFAULT_TYPE;
    }

    private static function known(string $stored): ?string
    {
        $stored = trim($stored);
        if ($stored === '') {
            return null;
        }
        $types = self::types();
        if (isset($types[$stored])) {
            return $stored;
        }

        $normalised = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $stored));
        foreach (array_keys($types) as $type) {
            if (strtolower($type) === $normalised) {
                return $type;
            }
        }

        return null;
    }

    /** @return array<string,string> */
    public static function optionKeys(): array
    {
        $out = [];
        foreach (self::all() as $type) {
            $out[$type] = self::languageKeyFor($type);
        }

        return $out;
    }

    public static function languageKeyFor(string $type): string
    {
        return 'AIBOOST_V1_BOX1_TYPE_' . self::screamingSnake($type);
    }

    /** @return list<array{anchor:string,labelKey:string,types:list<string>}> the picker categories, in screen order */
    public static function categories(): array
    {
        $anchors = [self::GENERIC => self::DEFAULT_TYPE];
        $folded  = [];
        foreach (self::trees() as $tree) {
            $anchors += $tree->categoryAnchors();
            $folded  += $tree->foldedGroups();
        }

        $out = [];
        foreach (self::groups() as $group) {
            if (isset($folded[$group])) {
                continue;
            }
            if (!isset($anchors[$group])) {
                throw new \DomainException(
                    'the group "' . $group . '" names no category and folds into none, so every type in it '
                    . 'would vanish from the picker while the emitter went on publishing for them'
                );
            }

            $types = self::inGroup($group);
            foreach ($folded as $fold => $into) {
                if ($into === $group) {
                    $types = [...$types, ...self::inGroup($fold)];
                }
            }

            $out[] = [
                'anchor'   => $anchors[$group],
                'labelKey' => 'COM_AIBOOST_SCHEMA_CAT_' . self::screamingSnake($anchors[$group]),
                'types'    => $types,
            ];
        }

        return $out;
    }

    public static function screamingSnake(string $type): string
    {
        return strtoupper((string) preg_replace('/(?<!^)[A-Z]/', '_$0', trim($type)));
    }
}
