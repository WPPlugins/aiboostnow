<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class WordPressPlugin
{
    public const NETWORK_ACTIVATION_REFUSED = 'AIBOOST_WP_NETWORK_ACTIVATION_REFUSED';

    public static function boot(string $mainFile, ?WordPressContainer $container = null): void
    {
        $folder = plugin_dir_path($mainFile);
        WordPressHostFacts::say($folder);
        $container ??= WordPressContainer::forRequest($folder);
        $container->loadedBy($mainFile);

        register_activation_hook($mainFile, static function (bool $networkWide = false) use ($container): void {
            self::activate($container, $networkWide);
        });
        register_deactivation_hook($mainFile, static function () use ($container): void {
            self::deactivate($container);
        });
        $container->wire();
    }

    public static function activate(WordPressContainer $container, bool $networkWide): void
    {
        if ($networkWide && is_multisite()) {
            wp_die(esc_html($container->text()->translate(self::NETWORK_ACTIVATION_REFUSED)), '', ['back_link' => true]);
        }
        $container->activate();
    }

    public static function deactivate(WordPressContainer $container): void
    {
        $container->deactivate();
    }

    public static function uninstall(WordPressContainer $container, string $pluginFolder): void
    {
        WordPressHostFacts::say($pluginFolder);
        $container->uninstall();
    }
}
