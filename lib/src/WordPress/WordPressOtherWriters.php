<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Health\Artefacts;
use AiBoost\V1\Core\Health\HostWriters;

defined('ABSPATH') or die;

final class WordPressOtherWriters
{
    private const SUITE = [Artefacts::PAGE, Artefacts::PAGE_SEO, Artefacts::SOCIAL_TAGS, Artefacts::SITEMAP, Artefacts::LLMS, Artefacts::ROBOTS];

    /** @var array<string,array{nameKey:string,writes:list<string>}> */
    private const PLUGINS = [
        'wordpress-seo'           => ['nameKey' => 'AIBOOST_WP_PLUGIN_YOAST_SEO', 'writes' => self::SUITE],
        'seo-by-rank-math'        => ['nameKey' => 'AIBOOST_WP_PLUGIN_RANK_MATH', 'writes' => self::SUITE],
        'all-in-one-seo-pack'     => ['nameKey' => 'AIBOOST_WP_PLUGIN_AIOSEO', 'writes' => self::SUITE],
        'all-in-one-seo-pack-pro' => ['nameKey' => 'AIBOOST_WP_PLUGIN_AIOSEO', 'writes' => self::SUITE],
        'wp-seopress'             => ['nameKey' => 'AIBOOST_WP_PLUGIN_SEOPRESS', 'writes' => self::SUITE],
        'website-llms-txt'        => ['nameKey' => 'AIBOOST_WP_PLUGIN_WEBSITE_LLMS_TXT', 'writes' => [Artefacts::LLMS]],
        'block-ai-crawlers'       => ['nameKey' => 'AIBOOST_WP_PLUGIN_BLOCK_AI_CRAWLERS', 'writes' => [Artefacts::ROBOTS]],
        'ai-content-signals'      => ['nameKey' => 'AIBOOST_WP_PLUGIN_AI_CONTENT_SIGNALS', 'writes' => [Artefacts::ROBOTS]],
        'better-robots-txt'       => ['nameKey' => 'AIBOOST_WP_PLUGIN_BETTER_ROBOTS_TXT', 'writes' => [Artefacts::ROBOTS]],
    ];

    public static function nameKeyOf(string $folder): string
    {
        return self::PLUGINS[$folder]['nameKey'] ?? '';
    }

    public static function said(): HostWriters
    {
        $writers = [];
        foreach (self::PLUGINS as $folder => $plugin) {
            foreach ($plugin['writes'] as $artefact) {
                $writers[$artefact][] = ['element' => $folder, 'nameKey' => $plugin['nameKey']];
            }
        }

        return new HostWriters($writers, []);
    }
}
