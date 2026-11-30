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

final class WordPressTermFields
{
    public const NONCE = 'aiboost_term_nonce';

    public const NONCE_ACTION = 'aiboost_save_term_fields';

    private const NOT_EDITED = ['post_format'];

    /** @phpstan-param list<WordPressField> $fields */
    public function __construct(
        private readonly array $fields,
        private readonly TextProviderPort $text,
        private readonly string $pluginFolder,
    ) {
    }

    public static function wire(WordPressContainer $container): void
    {
        $fields = new self($container->fields(WordPressField::ON_TERM), $container->text(), $container->pluginFolder());
        add_action('admin_init', [$fields, 'hookScreens']);
        add_action('created_term', [$fields, 'save'], 10, 3);
        add_action('edited_term', [$fields, 'save'], 10, 3);
        add_action('admin_enqueue_scripts', [$fields, 'enqueue']);
    }

    /** @phpstan-return list<string> */
    public static function taxonomies(): array
    {
        $taxonomies = [];
        foreach (get_taxonomies(['public' => true]) as $taxonomy) {
            if (!\in_array($taxonomy, self::NOT_EDITED, true) && is_taxonomy_viewable((string) $taxonomy)) {
                $taxonomies[] = (string) $taxonomy;
            }
        }

        return $taxonomies;
    }

    /** @phpstan-return list<WordPressField> */
    public function fieldsOn(string $taxonomy): array
    {
        if (!\in_array($taxonomy, self::taxonomies(), true)) {
            return [];
        }

        return array_values(array_filter($this->fields, static fn (WordPressField $field): bool => $field->drawnOn($taxonomy)));
    }

    public function hookScreens(): void
    {
        foreach (self::taxonomies() as $taxonomy) {
            add_action($taxonomy . '_add_form_fields', [$this, 'drawNew']);
            add_action($taxonomy . '_edit_form', [$this, 'drawEdit'], 10, 2);
        }
    }

    public function drawNew(string $taxonomy): void
    {
        $fields = $this->fieldsOn($taxonomy);
        if ($fields === []) {
            return;
        }
        wp_nonce_field(self::NONCE_ACTION, self::NONCE, false);
        echo '<h2>', esc_html($this->text->translate('AIBOOST_WP_BOX_TITLE')), '</h2>';
        foreach ($fields as $field) {
            $id = $field->id();
            echo '<div class="form-field term-', esc_attr($id), '-wrap">';
            echo '<label for="', esc_attr($id), '">', esc_html($this->text->translate($field->label)), '</label>';
            echo wp_kses($field->control('', new \stdClass(), $this->text), WordPressField::CONTROL_HTML);
            echo '<p class="description" id="', esc_attr($id . '-help'), '">', esc_html($this->text->translate($field->help)), '</p>';
            echo '</div>';
        }
    }

    public function drawEdit(\WP_Term $term, string $taxonomy = ''): void
    {
        $fields = $this->fieldsOn($term->taxonomy);
        if ($fields === []) {
            return;
        }
        wp_nonce_field(self::NONCE_ACTION, self::NONCE, false);
        echo '<h2>', esc_html($this->text->translate('AIBOOST_WP_BOX_TITLE')), '</h2>';
        echo '<table class="form-table" role="presentation"><tbody>';
        foreach ($fields as $field) {
            $id = $field->id();
            echo '<tr class="form-field term-', esc_attr($id), '-wrap"><th scope="row"><label for="', esc_attr($id), '">', esc_html($this->text->translate($field->label)), '</label></th><td>';
            echo wp_kses($field->control($field->shown((string) get_term_meta((int) $term->term_id, $field->key, true)), $term, $this->text), WordPressField::CONTROL_HTML);
            echo '<p class="description" id="', esc_attr($id . '-help'), '">', esc_html($this->text->translate($field->help)), '</p>';
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }

    public function save(int $termId, int $termTaxonomyId = 0, string $taxonomy = ''): void
    {
        if (!isset($_POST[self::NONCE], $_POST['taxonomy']) || sanitize_text_field(wp_unslash($_POST['taxonomy'])) !== $taxonomy) {
            return;
        }
        if (isset($_POST['tag_ID']) && (int) $_POST['tag_ID'] !== $termId) {
            return;
        }
        $term = get_term($termId, $taxonomy);
        if (!$term instanceof \WP_Term || $term->taxonomy !== $taxonomy) {
            return;
        }
        if (wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), self::NONCE_ACTION) === false || !current_user_can('edit_term', $termId)) {
            return;
        }

        WordPressFieldForm::save(WordPressField::ON_TERM, $termId, $term, $this->fieldsOn($taxonomy), $this->text, self::NONCE, self::NONCE_ACTION);
    }

    public function enqueue(string $hook = ''): void
    {
        if (!\in_array($hook, ['edit-tags.php', 'term.php'], true)) {
            return;
        }
        $screen   = get_current_screen();
        $taxonomy = $screen instanceof \WP_Screen ? (string) $screen->taxonomy : '';
        WordPressFieldForm::enqueueImagePicker($this->fieldsOn($taxonomy), $this->pluginFolder);
    }
}
