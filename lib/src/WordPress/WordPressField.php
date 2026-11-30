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

final class WordPressField
{
    public const ON_POST = 'post';

    public const ON_TERM = 'term';

    public const ON_USER = 'user';

    public const TEXT = 'text';

    public const TEXTAREA = 'textarea';

    public const ADDRESS = 'url';

    public const CHOICE = 'choice';

    public const IMAGE = 'image';

    public const MOMENT = 'moment';

    public const POSTED = 'aiboost';

    public const WIDE = 'large-text';

    public const CONTROL_HTML = [
        'input'    => ['type' => true, 'id' => true, 'name' => true, 'aria-describedby' => true, 'class' => true, 'value' => true],
        'textarea' => ['id' => true, 'name' => true, 'aria-describedby' => true, 'class' => true, 'rows' => true],
        'select'   => ['id' => true, 'name' => true, 'aria-describedby' => true, 'style' => true],
        'option'   => ['value' => true, 'selected' => true],
        'div'      => ['data-*' => true],
        'p'        => [],
        'button'   => ['type' => true, 'class' => true, 'data-*' => true, 'hidden' => true, 'style' => true],
        'img'      => ['data-*' => true, 'src' => true, 'alt' => true, 'style' => true, 'hidden' => true],
    ];

    public const ANY_OTHER = '*';

    private const STORED_MOMENT = '/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})(?::\d{2})?$/';

    /**
     * @phpstan-param list<string> $only the subtypes (post types, taxonomies) it is drawn on; empty for every one the screen serves
     * @phpstan-param (\Closure(object,TextProviderPort):array<string,string>)|null $choices value => the words drawn, for a CHOICE
     * @phpstan-param (\Closure(string):string)|null $shown the stored value as the form shows it, when the layer reads more than one spelling
     * @phpstan-param array<string,string> $helpOn subtype => the help drawn there instead of `$help`, so a page's help names a page
     */
    public function __construct(
        public readonly string $key,
        public readonly string $kind,
        public readonly string $section,
        public readonly string $label,
        public readonly string $help,
        public readonly array $only = [],
        private readonly ?\Closure $choices = null,
        private readonly ?\Closure $shown = null,
        private readonly array $helpOn = [],
    ) {
    }

    public function helpOn(string $subtype): string
    {
        return $this->helpOn[$subtype] ?? ($subtype === 'post' ? $this->help : $this->helpOn[self::ANY_OTHER] ?? $this->help);
    }

    /**
     * @phpstan-param array<string,string> $keys value => language key
     * @phpstan-return \Closure(object,TextProviderPort):array<string,string>
     */
    public static function choicesOf(array $keys): \Closure
    {
        return static fn (object $owner, TextProviderPort $text): array => array_map(static fn (string $key): string => $text->translate($key), $keys);
    }

    public function drawnOn(string $subtype): bool
    {
        return $this->only === [] || \in_array($subtype, $this->only, true);
    }

    /** @phpstan-return array<string,string> */
    public function choices(object $owner, TextProviderPort $text): array
    {
        if ($this->choices === null) {
            return [];
        }
        $out = [];
        foreach (($this->choices)($owner, $text) as $value => $words) {
            $out[(string) $value] = $words;
        }

        return $out;
    }

    public function shown(string $stored): string
    {
        $stored = trim($stored);
        if ($this->shown !== null) {
            return ($this->shown)($stored);
        }

        if ($this->kind === self::IMAGE) {
            return (new WordPressImageReference())->clean($stored);
        }

        return $this->kind === self::MOMENT && preg_match(self::STORED_MOMENT, $stored, $m) === 1 ? $m[1] . 'T' . $m[2] : $stored;
    }

    public function id(): string
    {
        return 'aiboost-' . str_replace('_', '-', ltrim($this->key, '_'));
    }

    /** @phpstan-param string $width the class WordPress gives a text field on that screen */
    public function control(string $value, object $owner, TextProviderPort $text, string $width = self::WIDE): string
    {
        $id     = $this->id();
        $common = ' id="' . esc_attr($id) . '" name="' . esc_attr(self::POSTED . '[' . $this->key . ']') . '" aria-describedby="' . esc_attr($id . '-help') . '"';

        return match ($this->kind) {
            self::TEXTAREA => '<textarea' . $common . ' class="' . esc_attr($width) . '" rows="3">' . esc_textarea($value) . '</textarea>',
            self::CHOICE   => $this->choice($common, $value, $owner, $text),
            self::MOMENT   => '<input type="datetime-local"' . $common . ' value="' . esc_attr($value) . '" />',
            self::IMAGE    => self::image($common, $value, $text, $width),
            default        => '<input type="' . ($this->kind === self::ADDRESS ? 'url' : 'text') . '"' . $common . ' class="' . esc_attr($width) . '" value="' . esc_attr($value) . '" />',
        };
    }

    public function posted(string $nonce, string $action): ?string
    {
        if (!isset($_POST[$nonce]) || !\is_string($_POST[$nonce]) || wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce])), $action) === false) {
            return null;
        }
        if (!isset($_POST[self::POSTED][$this->key]) || !\is_string($_POST[self::POSTED][$this->key])) {
            return null;
        }

        return match ($this->kind) {
            self::TEXTAREA             => sanitize_textarea_field(wp_unslash($_POST[self::POSTED][$this->key])),
            self::ADDRESS, self::IMAGE => wp_strip_all_tags(wp_unslash($_POST[self::POSTED][$this->key])),
            default                    => sanitize_text_field(wp_unslash($_POST[self::POSTED][$this->key])),
        };
    }

    /** @phpstan-return ?string what is stored: '' removes the meta, null leaves it as it is */
    public function clean(string $posted, object $owner, TextProviderPort $text): ?string
    {
        $posted = trim($posted);

        return match ($this->kind) {
            self::TEXTAREA        => sanitize_textarea_field($posted),
            self::ADDRESS, self::IMAGE => esc_url_raw($posted),
            self::CHOICE          => \array_key_exists($posted, $this->choices($owner, $text)) ? $posted : null,
            self::MOMENT          => $posted === '' ? '' : (preg_match(self::STORED_MOMENT, $posted, $m) === 1 ? $m[1] . ' ' . $m[2] : null),
            default               => sanitize_text_field($posted),
        };
    }

    private function choice(string $common, string $value, object $owner, TextProviderPort $text): string
    {
        $out = '<select' . $common . ' style="padding-right:32px">';
        foreach ($this->choices($owner, $text) as $option => $words) {
            $option = (string) $option;
            $out   .= '<option value="' . esc_attr($option) . '"' . ($option === $value ? ' selected="selected"' : '') . '>' . esc_html($words) . '</option>';
        }

        return $out . '</select>';
    }

    private static function image(string $common, string $value, TextProviderPort $text, string $width): string
    {
        $select = $text->translate('AIBOOST_WP_IMAGE_SELECT');
        $none   = $value === '';

        return '<div data-aiboost-image="">'
            . '<input type="url"' . $common . ' class="' . esc_attr($width) . '" value="' . esc_attr($value) . '" />'
            . '<p><button type="button" class="button" data-aiboost-image-select="" data-title="' . esc_attr($select) . '">' . esc_html($select) . '</button> '
            . '<button type="button" class="button button-link-delete" data-aiboost-image-remove=""' . ($none ? ' hidden style="display:none"' : '') . '>' . esc_html($text->translate('AIBOOST_WP_IMAGE_REMOVE')) . '</button></p>'
            . '<img data-aiboost-image-preview="" src="' . esc_url($value) . '" alt="" style="max-width:300px;height:auto"' . ($none ? ' hidden' : '') . ' />'
            . '</div>';
    }
}
