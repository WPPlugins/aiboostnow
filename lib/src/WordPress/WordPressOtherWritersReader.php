<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Health\Artefacts;

defined('ABSPATH') or die;

final class WordPressOtherWritersReader
{
    /** @phpstan-return array<string,list<string>> */
    public static function read(): array
    {
        $active  = self::activeFolders();
        $writing = [];
        foreach (self::READERS as $folder => $reader) {
            if (!isset($active[$folder])) {
                continue;
            }
            foreach (self::$reader() as $artefact) {
                $writing[$artefact][] = $folder;
            }
        }

        return $writing;
    }

    private const READERS = [
        'wordpress-seo'           => 'yoast',
        'seo-by-rank-math'        => 'rankMath',
        'all-in-one-seo-pack'     => 'aioseo',
        'all-in-one-seo-pack-pro' => 'aioseo',
        'wp-seopress'             => 'seoPress',
        'website-llms-txt'        => 'llmsOnly',
        'block-ai-crawlers'       => 'robotsOnly',
        'ai-content-signals'      => 'robotsOnly',
        'better-robots-txt'       => 'robotsOnly',
    ];

    /** @phpstan-return array<string,true> */
    private static function activeFolders(): array
    {
        $plugins = (array) get_option('active_plugins', []);
        if (is_multisite()) {
            $plugins = array_merge($plugins, array_keys((array) get_site_option('active_sitewide_plugins', [])));
        }

        $folders = [];
        foreach ($plugins as $plugin) {
            $folders[strtok((string) $plugin, '/')] = true;
        }

        return $folders;
    }

    /** @phpstan-return list<string> */
    private static function yoast(): array
    {
        $main   = self::arrayOption('wpseo');
        $social = self::arrayOption('wpseo_social');

        return self::on([
            Artefacts::PAGE        => true,
            Artefacts::PAGE_SEO    => true,
            Artefacts::SOCIAL_TAGS => (bool) ($social['opengraph'] ?? true) || (bool) ($social['twitter'] ?? true),
            Artefacts::SITEMAP     => (bool) ($main['enable_xml_sitemap'] ?? true),
            Artefacts::LLMS        => (bool) ($main['enable_llms_txt'] ?? false),
            Artefacts::ROBOTS      => true,
        ]);
    }

    /** @phpstan-return list<string> */
    private static function rankMath(): array
    {
        $connection = self::arrayOption('rank_math_connect_data');
        $past       = \defined('RANK_MATH_REGISTRATION_SKIP') && \constant('RANK_MATH_REGISTRATION_SKIP')
            || (bool) get_option('rank_math_registration_skip', false)
            || (!empty($connection['connected']) && !empty($connection['api_key']));
        if (!$past) {
            return [];
        }

        $modules = self::arrayOption('rank_math_modules');
        $general = self::arrayOption('rank-math-options-general');
        $sitemap = \in_array('sitemap', $modules, true);

        return self::on([
            Artefacts::PAGE        => true,
            Artefacts::PAGE_SEO    => true,
            Artefacts::SOCIAL_TAGS => true,
            Artefacts::SITEMAP     => $sitemap,
            Artefacts::LLMS        => \in_array('llms-txt', $modules, true),
            Artefacts::ROBOTS      => $sitemap || trim((string) ($general['robots_txt_content'] ?? '')) !== '',
        ]);
    }

    /** @phpstan-return list<string> */
    private static function aioseo(): array
    {
        $stored  = get_option('aioseo_options', '');
        $options = \is_string($stored) ? json_decode($stored, true) : $stored;
        $options = \is_array($options) ? $options : [];
        $switch  = static function (array $path, bool $default) use ($options): bool {
            $value = $options;
            foreach ($path as $key) {
                if (!\is_array($value) || !\array_key_exists($key, $value)) {
                    return $default;
                }
                $value = $value[$key];
            }

            return (bool) $value;
        };

        return self::on([
            Artefacts::PAGE        => true,
            Artefacts::PAGE_SEO    => true,
            Artefacts::SOCIAL_TAGS => $switch(['social', 'facebook', 'general', 'enable'], true)
                || $switch(['social', 'twitter', 'general', 'enable'], true),
            Artefacts::SITEMAP     => $switch(['sitemap', 'general', 'enable'], true),
            Artefacts::LLMS        => $switch(['sitemap', 'llms', 'enable'], false),
            Artefacts::ROBOTS      => true,
        ]);
    }

    /** @phpstan-return list<string> */
    private static function seoPress(): array
    {
        $toggles  = self::arrayOption('seopress_toggle');
        $sitemaps = self::arrayOption('seopress_xml_sitemap_option_name');
        $on       = static fn (array $options, string $key): bool => ($options[$key] ?? null) === '1';

        return self::on([
            Artefacts::PAGE        => $on($toggles, 'toggle-titles'),
            Artefacts::PAGE_SEO    => $on($toggles, 'toggle-titles'),
            Artefacts::SOCIAL_TAGS => $on($toggles, 'toggle-social'),
            Artefacts::SITEMAP     => $on($toggles, 'toggle-xml-sitemap') && $on($sitemaps, 'seopress_xml_sitemap_general_enable'),
            Artefacts::ROBOTS      => $on($toggles, 'toggle-xml-sitemap'),
        ]);
    }

    /** @phpstan-return list<string> */
    private static function llmsOnly(): array
    {
        return [Artefacts::LLMS];
    }

    /** @phpstan-return list<string> */
    private static function robotsOnly(): array
    {
        return [Artefacts::ROBOTS];
    }

    /** @phpstan-return array<mixed> */
    private static function arrayOption(string $name): array
    {
        $value = get_option($name, []);

        return \is_array($value) ? $value : [];
    }

    /**
     * @phpstan-param array<string,bool> $groups
     * @phpstan-return list<string>
     */
    private static function on(array $groups): array
    {
        return array_keys(array_filter($groups));
    }
}
