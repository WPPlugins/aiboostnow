<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskFields;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\Task\TaskRun;

defined('ABSPATH') or die;

final class WordPressTasks
{
    public const ACTION = 'aiboost';

    public const NONCE = 'aiboost';

    public const TOKEN_HEADER = 'HTTP_X_CSRF_TOKEN';

    public const FAILURE_SOURCE = 'aiboost';

    public const KEPT_FIELD = 'aiboost_admin_field_kept';

    public const KEPT_SETTINGS = 'aiboost_admin_settings_kept';

    private const RAW_ADDRESSES = ['url'];

    private const RAW_TEXT = ['part', 'file'];

    private const RAW_LINES = ['changed'];

    private const SEARCH = ['q'];

    private static bool $answering = false;

    public static function wire(WordPressContainer $container): void
    {
        add_action('wp_ajax_' . self::ACTION, static function () use ($container): void {
            $server = ['REQUEST_METHOD' => isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : 'GET'];
            $answer = self::quietly(static fn (): array => self::answer($container, $server, self::signed(), self::fields(false), self::fields(true)));
            wp_send_json($answer, null, TaskRun::JSON_FLAGS);
        });
    }

    // Each function here that reads input verifies the nonce itself, as WPCS asks: WordPress/Sniffs/Security/NonceVerificationSniff.php
    private static function signed(): bool
    {
        return isset($_SERVER[self::TOKEN_HEADER]) && wp_verify_nonce(sanitize_text_field(wp_unslash($_SERVER[self::TOKEN_HEADER])), self::NONCE) !== false;
    }

    public static function fields(bool $posted): TaskFields
    {
        return TaskFields::over(
            static fn (string $name, mixed $default, string $kind): mixed => self::field($posted, $name, $default, $kind),
            static fn (string $name): bool => self::sent($posted, $name)
        );
    }

    /**
     * @phpstan-param array<string,mixed> $server
     * @phpstan-return array<string,mixed>
     */
    public static function answer(WordPressContainer $container, array $server, bool $mine, TaskFields $fields, TaskFields $posted): array
    {
        $task       = $fields->cmd('task');
        $method     = strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET'));
        $registered = $container->task($task);
        $asker      = new WordPressAsker();
        $run        = new TaskRun(
            new WordPressCachedPages(),
            $container->errorLog(),
            static fn (): array => $container->settingsStore()->read()->settings(),
            self::FAILURE_SOURCE
        );

        $work = static function () use ($container, $mine, $fields, $posted, $task, $method, $registered, $asker): array {
            if (!$mine) {
                return ['ok' => false, 'reason' => 'token'];
            }
            if (!$asker->may(Right::Manage)) {
                return ['ok' => false, 'reason' => Right::Manage->refusal()];
            }
            if ($registered === null) {
                return ['ok' => false, 'reason' => 'unanswered'];
            }

            return ($registered->handle)($container, new TaskRequest(
                $task,
                $method,
                $fields,
                $posted,
                $asker,
                static fn (): \DateTimeImmutable => new \DateTimeImmutable('now', new \DateTimeZone('UTC'))
            ));
        };

        self::$answering = true;
        try {
            return $run->answer($task, $method, $registered !== null && $registered->writes, $work);
        } finally {
            self::$answering = false;
        }
    }

    public static function answering(): bool
    {
        return self::$answering;
    }

    /**
     * @phpstan-param \Closure():array<string,mixed> $work
     * @phpstan-return array<string,mixed>
     */
    private static function quietly(\Closure $work): array
    {
        ob_start();
        try {
            $answer = $work();
        } catch (\Throwable $e) {
            ob_end_clean();

            throw $e;
        }
        ob_end_clean();

        return $answer;
    }

    private static function field(bool $posted, string $name, mixed $default, string $kind): mixed
    {
        if (!isset($_SERVER[self::TOKEN_HEADER]) || wp_verify_nonce(sanitize_text_field(wp_unslash($_SERVER[self::TOKEN_HEADER])), self::NONCE) === false) {
            return $default;
        }
        if ($kind === 'array') {
            return $posted ? self::settings($name, $default) : $default;
        }
        $kept = apply_filters(self::KEPT_FIELD, null, $name, $posted);
        if ($kept !== null) {
            return TaskFields::filtered($kept, $default, $kind);
        }
        if ($kind === 'raw') {
            return self::raw($posted, $name, $default);
        }
        if (\in_array($name, self::SEARCH, true)) {
            if ($posted) {
                return isset($_POST[$name]) && \is_string($_POST[$name]) ? TaskFields::filtered(wp_kses(wp_unslash($_POST[$name]), []), $default, $kind) : $default;
            }

            return isset($_REQUEST[$name]) && \is_string($_REQUEST[$name]) ? TaskFields::filtered(wp_kses(wp_unslash($_REQUEST[$name]), []), $default, $kind) : $default;
        }
        if ($posted) {
            return isset($_POST[$name]) && \is_string($_POST[$name]) ? TaskFields::filtered(sanitize_text_field(wp_unslash($_POST[$name])), $default, $kind) : $default;
        }

        return isset($_REQUEST[$name]) && \is_string($_REQUEST[$name]) ? TaskFields::filtered(sanitize_text_field(wp_unslash($_REQUEST[$name])), $default, $kind) : $default;
    }

    private static function raw(bool $posted, string $name, mixed $default): mixed
    {
        if (!isset($_SERVER[self::TOKEN_HEADER]) || wp_verify_nonce(sanitize_text_field(wp_unslash($_SERVER[self::TOKEN_HEADER])), self::NONCE) === false) {
            return $default;
        }
        if (\in_array($name, self::RAW_ADDRESSES, true)) {
            if ($posted) {
                return isset($_POST[$name]) && \is_string($_POST[$name]) ? esc_url_raw(wp_unslash($_POST[$name])) : $default;
            }

            return isset($_REQUEST[$name]) && \is_string($_REQUEST[$name]) ? esc_url_raw(wp_unslash($_REQUEST[$name])) : $default;
        }
        if (\in_array($name, self::RAW_TEXT, true)) {
            if ($posted) {
                return isset($_POST[$name]) && \is_string($_POST[$name]) ? sanitize_text_field(wp_unslash($_POST[$name])) : $default;
            }

            return isset($_REQUEST[$name]) && \is_string($_REQUEST[$name]) ? sanitize_text_field(wp_unslash($_REQUEST[$name])) : $default;
        }
        if (\in_array($name, self::RAW_LINES, true)) {
            if ($posted) {
                return isset($_POST[$name]) && \is_string($_POST[$name]) ? sanitize_textarea_field(wp_unslash($_POST[$name])) : $default;
            }

            return isset($_REQUEST[$name]) && \is_string($_REQUEST[$name]) ? sanitize_textarea_field(wp_unslash($_REQUEST[$name])) : $default;
        }

        return $default;
    }

    private static function settings(string $name, mixed $default): mixed
    {
        if (!isset($_SERVER[self::TOKEN_HEADER]) || wp_verify_nonce(sanitize_text_field(wp_unslash($_SERVER[self::TOKEN_HEADER])), self::NONCE) === false) {
            return $default;
        }
        if (!isset($_POST[$name]) || !\is_array($_POST[$name])) {
            return $default;
        }
        $kept     = apply_filters(self::KEPT_SETTINGS, [], $name);
        $settings = \is_array($kept) ? $kept : [];
        foreach (WordPressSettingMeanings::all() as $key => $meaning) {
            if (\array_key_exists($key, $settings) || !isset($_POST[$name][$key])) {
                continue;
            }
            $list = \is_array($_POST[$name][$key]);
            $settings[$key] = match ($meaning) {
                WordPressSettingMeanings::LINES             => $list ? map_deep(wp_unslash($_POST[$name][$key]), 'sanitize_textarea_field') : sanitize_textarea_field(wp_unslash($_POST[$name][$key])),
                WordPressSettingMeanings::ADDRESS           => $list ? map_deep(wp_unslash($_POST[$name][$key]), 'esc_url_raw') : esc_url_raw(wp_unslash($_POST[$name][$key])),
                WordPressSettingMeanings::SPACED            => $list ? map_deep(wp_unslash($_POST[$name][$key]), 'sanitize_text_field') : wp_kses(wp_unslash($_POST[$name][$key]), []),
                WordPressSettingMeanings::VERIFICATION_HTML => $list ? '' : wp_kses(wp_unslash($_POST[$name][$key]), WordPressSettingMeanings::VERIFICATION_TAGS),
                default                                     => $list ? map_deep(wp_unslash($_POST[$name][$key]), 'sanitize_text_field') : sanitize_text_field(wp_unslash($_POST[$name][$key])),
            };
        }

        return $settings;
    }

    private static function sent(bool $posted, string $name): bool
    {
        if (!isset($_SERVER[self::TOKEN_HEADER]) || wp_verify_nonce(sanitize_text_field(wp_unslash($_SERVER[self::TOKEN_HEADER])), self::NONCE) === false) {
            return false;
        }

        return $posted ? isset($_POST[$name]) : isset($_REQUEST[$name]);
    }
}
