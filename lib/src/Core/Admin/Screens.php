<?php

/**
 * @package     AiBoost\V1\Core\Admin
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Admin;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Manifest\Field;
use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

final class Screens
{
    public const DRAWABLE_TYPES = ['toggle', 'select', 'text', 'textarea', 'repeat', 'number', 'url', 'media', 'picker', 'json'];

    public const SCREENS = [
        'org'            => ['tab' => 'box1', 'titleKey' => 'COM_AIBOOST_NAV_ORG'],
        'titles'         => ['tab' => 'box0', 'titleKey' => 'COM_AIBOOST_NAV_TITLES'],
        'social'         => ['tab' => 'box2', 'titleKey' => 'COM_AIBOOST_NAV_SOCIAL'],
        'search-engines' => ['tab' => 'sitemap', 'titleKey' => 'COM_AIBOOST_NAV_SITEMAP'],
        'robots'         => ['tab' => 'robots', 'titleKey' => 'COM_AIBOOST_NAV_ROBOTS'],
        'aeo'            => ['tab' => 'ai', 'titleKey' => 'COM_AIBOOST_NAV_AEO'],
        'analytics'      => ['tab' => 'box4', 'titleKey' => 'COM_AIBOOST_NAV_ANALYTICS'],
    ];

    /** @phpstan-return array<string,array{tab:string,titleKey:string}> Core's screens, then each tree's */
    public static function all(): array
    {
        $screens = self::SCREENS;
        foreach (BuiltTrees::answering(ScreensTree::class) as $tree) {
            $screens += $tree->screens();
        }

        return $screens;
    }

    /** @return list<string> the screen ids the admin draws */
    public static function screens(): array
    {
        return array_keys(self::all());
    }

    public static function isDrawn(string $screen): bool
    {
        return isset(self::all()[$screen]);
    }

    public static function tab(string $screen): string
    {
        return (string) (self::all()[$screen]['tab'] ?? '');
    }

    public static function titleKey(string $screen): string
    {
        return (string) (self::all()[$screen]['titleKey'] ?? '');
    }

    /**
     * @return array<string,string>
     */
    public static function itemTab(): array
    {
        $out = [];
        foreach (self::all() as $screen => $spec) {
            $out[$screen] = (string) $spec['tab'];
        }

        return $out;
    }

    /**
     * @return list<Field>
     */
    public static function fields(string $screen): array
    {
        if (!self::isDrawn($screen)) {
            return [];
        }

        $tab = self::tab($screen);

        return array_values(array_filter(
            Registry::all(),
            static fn (Field $field): bool => $field->tab === $tab
        ));
    }

    /**
     * @return list<string>
     */
    public static function ownedKeys(string $screen): array
    {
        return array_map(static fn (Field $f): string => $f->key, self::fields($screen));
    }

    /**
     * @return list<string> a sentence-free list of "screen:type" pairs; empty = sound
     */
    public static function undrawable(): array
    {
        $bad = [];
        foreach (self::screens() as $screen) {
            foreach (self::fields($screen) as $field) {
                if (!\in_array($field->type, self::DRAWABLE_TYPES, true)) {
                    $bad[] = $screen . ':' . $field->type;
                }
            }
        }

        return array_values(array_unique($bad));
    }
}
