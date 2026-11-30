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

final class WordPressPostBox
{
    public const ID = 'aiboost';

    public const NONCE = 'aiboost_box_nonce';

    public const NONCE_ACTION = 'aiboost_save_post_box';

    private const SECTIONS = [
        'AIBOOST_WP_BOX_HEADING_PAGE_SEO',
        'AIBOOST_WP_BOX_HEADING_SOCIAL_SHARING',
        'AIBOOST_WP_BOX_HEADING_STRUCTURED_DATA',
    ];

    private const NOT_EDITED = ['attachment'];

    /** @phpstan-param list<WordPressField> $fields */
    public function __construct(
        private readonly array $fields,
        private readonly TextProviderPort $text,
        private readonly string $pluginFolder,
    ) {
    }

    public static function wire(WordPressContainer $container): void
    {
        $box = new self($container->fields(WordPressField::ON_POST), $container->text(), $container->pluginFolder());
        add_action('add_meta_boxes', [$box, 'add'], 10, 2);
        add_action('save_post', [$box, 'save'], 10, 2);
        add_action('admin_enqueue_scripts', [$box, 'enqueue']);
    }

    /** @phpstan-return list<string> */
    public static function postTypes(): array
    {
        $types = [];
        foreach (get_post_types(['public' => true]) as $type) {
            if (!\in_array($type, self::NOT_EDITED, true) && is_post_type_viewable((string) $type)) {
                $types[] = (string) $type;
            }
        }

        return $types;
    }

    /** @phpstan-return list<WordPressField> */
    public function fieldsOn(string $postType): array
    {
        if (!\in_array($postType, self::postTypes(), true)) {
            return [];
        }

        return array_values(array_filter($this->fields, static fn (WordPressField $field): bool => $field->drawnOn($postType)));
    }

    public function add(string $postType, mixed $post = null): void
    {
        if ($this->fieldsOn($postType) === []) {
            return;
        }

        add_meta_box(
            self::ID,
            esc_html($this->text->translate('AIBOOST_WP_BOX_TITLE')),
            [$this, 'draw'],
            $postType,
            'normal',
            'default',
            ['__block_editor_compatible_meta_box' => true, '__back_compat_meta_box' => false]
        );
    }

    public function draw(\WP_Post $post): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE, false);

        $sections = [];
        foreach ($this->fieldsOn($post->post_type) as $field) {
            $sections[$field->section][] = $field;
        }
        uksort($sections, static fn (string $a, string $b): int => self::order($a) <=> self::order($b));

        foreach ($sections as $heading => $fields) {
            echo '<h3>', esc_html($this->text->translate($heading)), '</h3>';
            echo '<table class="form-table" role="presentation"><tbody>';
            foreach ($fields as $field) {
                $this->row($field, $post);
            }
            echo '</tbody></table>';
        }
    }

    public function save(int $postId, mixed $post = null): void
    {
        if (!isset($_POST[self::NONCE]) || (\defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_autosave($postId) !== false || wp_is_post_revision($postId) !== false) {
            return;
        }
        if (!isset($_POST['post_ID']) || (int) $_POST['post_ID'] !== $postId || !$post instanceof \WP_Post || (int) $post->ID !== $postId) {
            return;
        }
        if (wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), self::NONCE_ACTION) === false || !current_user_can('edit_post', $postId)) {
            return;
        }

        WordPressFieldForm::save(WordPressField::ON_POST, $postId, $post, $this->fieldsOn($post->post_type), $this->text, self::NONCE, self::NONCE_ACTION);
    }

    public function enqueue(string $hook = ''): void
    {
        if (!\in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        $screen = get_current_screen();
        $type   = $screen instanceof \WP_Screen ? $screen->post_type : '';
        WordPressFieldForm::enqueueImagePicker($this->fieldsOn($type), $this->pluginFolder);
    }

    private static function order(string $section): int
    {
        $at = array_search($section, self::SECTIONS, true);

        return $at === false ? \count(self::SECTIONS) : $at;
    }

    private function row(WordPressField $field, \WP_Post $post): void
    {
        $id = $field->id();
        echo '<tr><th scope="row"><label for="', esc_attr($id), '">', esc_html($this->text->translate($field->label)), '</label></th><td>';
        echo wp_kses($field->control($field->shown((string) get_post_meta($post->ID, $field->key, true)), $post, $this->text), WordPressField::CONTROL_HTML);
        echo '<p class="description" id="', esc_attr($id . '-help'), '">', esc_html($this->text->translate($field->helpOn($post->post_type))), '</p>';
        echo '</td></tr>';
    }
}
