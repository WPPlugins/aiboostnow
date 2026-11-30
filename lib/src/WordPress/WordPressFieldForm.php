<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class WordPressFieldForm
{
    public const SCRIPT = 'media/js/ab-post-box.js';

    /** @phpstan-param list<WordPressField> $fields */
    public static function save(string $on, int $id, object $owner, array $fields, TextProviderPort $text, string $nonce, string $action): void
    {
        foreach ($fields as $field) {
            $posted = $field->posted($nonce, $action);
            if ($posted === null) {
                continue;
            }
            $value = $field->clean($posted, $owner, $text);
            if ($value === null) {
                continue;
            }
            if ($value === '') {
                match ($on) {
                    WordPressField::ON_POST => delete_post_meta($id, $field->key),
                    WordPressField::ON_TERM => delete_term_meta($id, $field->key),
                    default                 => delete_user_meta($id, $field->key),
                };

                continue;
            }
            $value = wp_slash($value);
            match ($on) {
                WordPressField::ON_POST => update_post_meta($id, $field->key, $value),
                WordPressField::ON_TERM => update_term_meta($id, $field->key, $value),
                default                 => update_user_meta($id, $field->key, $value),
            };
        }
    }

    /** @phpstan-param list<WordPressField> $fields */
    public static function enqueueImagePicker(array $fields, string $pluginFolder): void
    {
        foreach ($fields as $field) {
            if ($field->kind === WordPressField::IMAGE) {
                wp_enqueue_media();
                $file = $pluginFolder . '/' . self::SCRIPT;
                wp_enqueue_script('aiboost-post-box', plugins_url(self::SCRIPT, $pluginFolder . '/' . basename(self::SCRIPT)), [], is_file($file) ? (string) filemtime($file) : false, true);

                return;
            }
        }
    }
}
