<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Admin\AdminBootstrap;
use AiBoost\V1\Core\Admin\Screens;
use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Task\Right;

defined('ABSPATH') or die;

final class WordPressAdminPage
{
    public const SLUG = 'aiboost';

    public const HOOK_SUFFIX = 'toplevel_page_' . self::SLUG;

    public const MENU_TITLE_KEY = 'AIBOOST_WP_MENU_TITLE';

    public const SETTINGS_LINK_KEY = 'AIBOOST_WP_PLUGIN_ROW_SETTINGS';

    public const MISSING_NOTICE_KEY = 'COM_AIBOOST_BOOT_FILE_MISSING';

    public const MENU_ICON = 'dashicons-admin-site-alt3';

    public const WRAPPER_ID = 'ab-wordpress';

    public const BASE_URL = 'admin-ajax.php?action=' . WordPressTasks::ACTION;

    public const STYLES = [
        'aiboost-tokens'     => 'media/css/ab-tokens.css',
        'aiboost-components' => 'media/css/ab-components.css',
    ];

    public const SCRIPTS = [
        'aiboost-boot'  => 'media/js/ab-boot-static.js',
        'aiboost-admin' => 'media/js/ab-admin.js',
    ];

    public const PAYLOAD_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    private const HAND_OVER = <<<'JS'
(function (w) {
    var b = w.aiBoostBootstrap || (w.aiBoostBootstrap = {});
    var p = JSON.parse(document.getElementById('ab-bootstrap').textContent);
    for (var k in p) { if (Object.prototype.hasOwnProperty.call(p, k)) { b[k] = p[k]; } }
    var o = b.stringOverrides;
    if (o && b.strings) {
        for (var j in o) { if (Object.prototype.hasOwnProperty.call(o, j)) { b.strings[j] = o[j]; } }
    }
})(window);
JS;

    public static function wire(WordPressContainer $container): void
    {
        add_action('admin_menu', static function () use ($container): void {
            $title = $container->text()->translate(self::MENU_TITLE_KEY);
            add_menu_page($title, $title, WordPressAsker::MANAGE, self::SLUG, static function () use ($container): void {
                self::render($container);
            }, self::MENU_ICON);
        });

        add_filter('plugin_action_links_' . plugin_basename($container->mainFile()), static function (array $links) use ($container): array {
            return array_merge([
                'settings' => '<a href="' . esc_url(admin_url('admin.php?page=' . self::SLUG)) . '">'
                    . esc_html($container->text()->translate(self::SETTINGS_LINK_KEY)) . '</a>',
            ], $links);
        });

        add_action('admin_enqueue_scripts', static function (string $hookSuffix) use ($container): void {
            if ($hookSuffix === self::HOOK_SUFFIX) {
                self::enqueue($container);
            }
        });
    }

    public static function enqueue(WordPressContainer $container): void
    {
        $main    = $container->mainFile();
        $version = $container->runningVersion();
        $version = $version === '' ? false : $version;

        $before = [];
        foreach (self::STYLES as $handle => $path) {
            wp_enqueue_style($handle, plugins_url($path, $main), $before, $version);
            $before = [$handle];
        }

        wp_enqueue_media();

        $before = [];
        foreach (self::SCRIPTS as $handle => $path) {
            wp_enqueue_script($handle, plugins_url($path, $main), $before, $version, ['strategy' => 'defer', 'in_footer' => false]);
            $before = [$handle];
        }
    }

    /** @phpstan-return array<string,mixed> the per-request half; the version-static half is the boot file's */
    public static function bootstrap(WordPressContainer $container): array
    {
        $read      = $container->settingsStore()->readMigratedWithoutDefaults();
        $asker     = new WordPressAsker();
        $text      = $container->text();
        $build     = $container->dockHost()[WordPressContentLanguages::class] ?? null;
        $languages = $build === null ? null : $build();
        $languages = $languages instanceof WordPressContentLanguages ? $languages : null;
        $build     = $container->dockHost()[WordPressLanguagesScreen::class] ?? null;
        $screen    = $build === null ? null : $build();

        return AdminBootstrap::build(
            $read,
            $container->siteFiles(),
            $container->row(HealthLastRun::ROW_KEY),
            $container->holdSource(),
            gmdate('c'),
            [
                'baseUrl'               => self::BASE_URL,
                'csrf'                  => wp_create_nonce(WordPressTasks::NONCE),
                'version'               => $container->runningVersion(),
                'siteReach'             => $container->siteReach($read->settings())->toArray(),
                'canEditCode'           => $asker->may(Right::Code),
                'contentLanguages'      => $languages?->publishedCount() ?? 0,
                'offeredLanguages'      => $languages?->offered() ?? [],
                'languagesScreen'       => $screen instanceof WordPressLanguagesScreen ? $screen->address() : '',
                'adminId'               => $asker->id(),
                'customFields'          => [],
                'mediaFields'           => [],
                'stringOverrides'       => [],
                'bootFileMissingNotice' => $text->translate(self::MISSING_NOTICE_KEY),
                'siteRoot'              => $container->siteFiles()->baseUrl(),
            ]
        );
    }

    public static function render(WordPressContainer $container): void
    {
        $payload    = (string) json_encode(self::bootstrap($container), self::PAYLOAD_FLAGS);
        $undrawable = Screens::undrawable();
        $text       = $container->text();

        echo '<div id="' . esc_attr(self::WRAPPER_ID) . '">' . "\n" . '<div class="ab-root">' . "\n";
        if ($undrawable !== []) {
            echo '<div class="ab-alert ab-alert--danger ab-alert--block"><strong>'
                . esc_html($text->translate('COM_AIBOOST_SCREEN_UNDRAWABLE_TITLE')) . '</strong> '
                . esc_html(sprintf($text->translate('COM_AIBOOST_SCREEN_UNDRAWABLE_BODY'), implode(', ', $undrawable)))
                . "</div>\n";
        }
        echo '<div id="ab-app"></div>' . "\n" . '</div>' . "\n" . '</div>' . "\n";

        wp_print_inline_script_tag($payload, ['type' => 'application/json', 'id' => 'ab-bootstrap']);
        wp_print_inline_script_tag(self::HAND_OVER);
    }
}
