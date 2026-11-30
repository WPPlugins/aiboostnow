<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Health\Artefacts;

defined('ABSPATH') or die;

final class OutputGroups
{
    /**
     * @var array<string,array{titleKey:string,switch:string,alsoSilenced:list<string>,artefact:string}>
     */
    private const GROUPS = [
        'titles' => [
            'titleKey'     => 'COM_AIBOOST_NAV_TITLES',
            'switch'       => 'enable_titles',
            'alsoSilenced' => [],
            'artefact'     => Artefacts::PAGE_SEO,
        ],
        'schema' => [
            'titleKey'     => 'COM_AIBOOST_STRUCTURED_DATA',
            'switch'       => 'enable_schema',
            'alsoSilenced' => [],
            'artefact'     => Artefacts::PAGE,
        ],
        'social' => [
            'titleKey'     => 'COM_AIBOOST_NAV_SOCIAL',
            'switch'       => 'enable_opengraph',
            'alsoSilenced' => ['enable_twitter_cards'],
            'artefact'     => Artefacts::SOCIAL_TAGS,
        ],
        'sitemap' => [
            'titleKey'     => 'COM_AIBOOST_NAV_SITEMAP',
            'switch'       => 'enable_sitemap',
            'alsoSilenced' => [],
            'artefact'     => Artefacts::SITEMAP,
        ],
        'aeo' => [
            'titleKey'     => 'COM_AIBOOST_NAV_AEO',
            'switch'       => 'enable_llms',
            'alsoSilenced' => [],
            'artefact'     => Artefacts::LLMS,
        ],
        'crawlers' => [
            'titleKey'     => 'COM_AIBOOST_NAV_ROBOTS',
            'switch'       => 'enable_robots',
            'alsoSilenced' => [],
            'artefact'     => Artefacts::ROBOTS,
        ],
    ];

    /** @phpstan-var ?array<string,array{titleKey:string,switch:string,alsoSilenced:list<string>,artefact:string}> */
    private static ?array $all = null;

    /** @phpstan-return array<string,array{titleKey:string,switch:string,alsoSilenced:list<string>,artefact:string}> */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }

        $groups = self::GROUPS;
        foreach (BuiltTrees::answering(OutputGroupsTree::class) as $tree) {
            foreach ($tree->alsoSilenced() as $group => $keys) {
                if (isset($groups[$group])) {
                    $groups[$group]['alsoSilenced'] = [...$groups[$group]['alsoSilenced'], ...$keys];
                }
            }
            $groups += $tree->outputGroups();
        }

        return self::$all = $groups;
    }

    /** @phpstan-return list<string> */
    public static function ids(): array
    {
        return array_keys(self::all());
    }

    public static function has(string $group): bool
    {
        return isset(self::all()[$group]);
    }

    /**
     * @param array<string,mixed> $settings the blob with manifest defaults applied
     */
    public static function isOn(array $settings, string $group): bool
    {
        foreach (self::keys($group) as $key) {
            $raw = $settings[$key] ?? '';
            if ((\is_string($raw) || \is_int($raw) ? (string) $raw : '') === '1') {
                return true;
            }
        }

        return false;
    }

    public static function primary(string $group): string
    {
        return (string) (self::all()[$group]['switch'] ?? '');
    }

    /**
     * @return list<string>
     */
    public static function alsoSilenced(string $group): array
    {
        return self::all()[$group]['alsoSilenced'] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function keys(string $group): array
    {
        if (!self::has($group)) {
            return [];
        }

        return array_values(array_merge([self::primary($group)], self::alsoSilenced($group)));
    }

    /**
     * @return list<string>
     */
    public static function ownedKeys(): array
    {
        $out = [];
        foreach (self::ids() as $group) {
            foreach (self::keys($group) as $key) {
                $out[] = $key;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param array<string,mixed>                                          $settings
     * @param list<array{artefact:string,extension:string,nameKey:string}> $contested from the detector
     * @return list<array{group:string,titleKey:string,on:bool,keys:list<string>,contestedBy:bool}>
     */
    public static function rows(array $settings, array $contested): array
    {
        $byArtefact = [];
        foreach ($contested as $area) {
            $artefact = (string) ($area['artefact'] ?? '');
            $nameKey  = (string) ($area['nameKey'] ?? '');
            if ($artefact !== '' && $nameKey !== '') {
                $byArtefact[$artefact] = true;
            }
        }

        $stoodDown = [];
        foreach (BuiltTrees::answering(StoodDownGroupsTree::class) as $tree) {
            $stoodDown = [...$stoodDown, ...$tree->stoodDownGroups()];
        }

        $out = [];
        foreach (self::all() as $group => $spec) {
            $artefact = $spec['artefact'];
            $out[]    = [
                'group'       => $group,
                'titleKey'    => $spec['titleKey'],
                'on'          => self::isOn($settings, $group) && !\in_array($group, $stoodDown, true),
                'keys'        => self::keys($group),
                'contestedBy' => $artefact !== '' && isset($byArtefact[$artefact]),
            ];
        }

        return $out;
    }
}
