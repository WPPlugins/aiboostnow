<?php

/**
 * @package     AiBoost\V1\Core\Help
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Help;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Extensions\ExtensionCatalogue;

defined('ABSPATH') or die;

final class HelpTopics
{
    private const TOPICS = [
        'structured-data'      => 'COM_AIBOOST_NAV_ORG',
        'page-seo'             => 'COM_AIBOOST_NAV_TITLES',
        'xml-sitemap'          => 'COM_AIBOOST_NAV_SITEMAP',
        'social-sharing'       => 'COM_AIBOOST_NAV_SOCIAL',
        'analytics'            => 'COM_AIBOOST_NAV_ANALYTICS',
        'ai-discovery'         => 'COM_AIBOOST_NAV_AEO',
        'robots-txt'           => 'COM_AIBOOST_NAV_ROBOTS',
        'site-health'          => 'COM_AIBOOST_NAV_HEALTH',
        'ai-access'            => 'COM_AIBOOST_NAV_AI_ACCESS',
        'backup-and-migration' => 'COM_AIBOOST_NAV_IMPORT',
        'pages'                => 'COM_AIBOOST_NAV_PAGES',
        'dashboard'            => 'COM_AIBOOST_NAV_DASHBOARD',
        'debug'                => 'COM_AIBOOST_NAV_DEBUG',
    ];

    public const BODY_PREFIX = 'COM_AIBOOST_HELPDOC_';

    public const MAX_LINES = 60;

    /** @phpstan-return array<string,string> topic => the language key that heads it, Core's first, then each tree's, then each extension's */
    public static function all(): array
    {
        $trees = [];
        foreach (BuiltTrees::answering(HelpTopicsTree::class) as $tree) {
            $trees += $tree->helpTopics();
        }

        return self::TOPICS + $trees + ExtensionCatalogue::helpTopics();
    }

    /** @phpstan-return list<string> */
    public static function ids(): array
    {
        return array_keys(self::all());
    }

    public static function has(string $id): bool
    {
        return isset(self::all()[$id]);
    }

    public static function labelKey(string $id): string
    {
        return self::all()[$id] ?? '';
    }

    public static function leadKey(string $id): string
    {
        return self::has($id) ? self::stem($id) . '_LEAD' : '';
    }

    public static function lineKey(string $id, int $n): string
    {
        return self::has($id) && $n >= 1 ? self::stem($id) . '_N' . $n : '';
    }

    private static function stem(string $id): string
    {
        return self::BODY_PREFIX . strtoupper(str_replace('-', '_', $id));
    }
}
