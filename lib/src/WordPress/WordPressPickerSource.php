<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Picker\PickerSourcePort;
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\Core\Transfer\PickedItemsPort;

defined('ABSPATH') or die;

final class WordPressPickerSource implements PickerSourcePort, PickedItemsPort
{
    public const PAGE = 'page';

    public const LEFT_OUT_TYPES = ['attachment', self::PAGE];

    public const LEFT_OUT_TAXONOMIES = ['post_format'];

    public const LIVE_STATUSES = ['publish', 'future', 'draft', 'pending', 'private'];

    public function __construct(private readonly \wpdb $db, private readonly ?TextProviderPort $text = null)
    {
    }

    public function search(string $picks, string $term): array
    {
        $term = trim($term);

        return match ($picks) {
            'article'  => $this->posts($this->contentTypes(), $term, false),
            'menuitem' => [...$this->latestPosts($term), ...$this->posts([self::PAGE], $term, true)],
            'category' => $this->terms($this->taxonomies(true), $term),
            'tag'      => $this->terms($this->taxonomies(false), $term),
            default    => [],
        };
    }

    public function titles(string $picks, array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $out[$id] = '';
        }
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return $out;
        }

        $rows = match ($picks) {
            'article'  => $this->postTitles($this->contentTypes(), $ids),
            'menuitem' => $this->postTitles([self::PAGE], $ids),
            'category' => $this->termTitles($this->taxonomies(true), $ids),
            'tag'      => $this->termTitles($this->taxonomies(false), $ids),
            default    => [],
        };
        foreach ($rows as $id => $title) {
            $out[$id] = $title;
        }
        if ($picks === 'menuitem' && \in_array(WordPressLatestPosts::ID, $ids, true)) {
            $out[WordPressLatestPosts::ID] = $this->latestPosts('')[0]['title'] ?? '';
        }

        return $out;
    }

    /** @phpstan-return list<array{id:int,title:string,meta:string}> the front page that shows the latest posts, when it does and its title holds the term */
    private function latestPosts(string $term): array
    {
        $title = WordPressLatestPosts::title($this->text);
        if (!WordPressLatestPosts::areTheFrontPage() || ($term !== '' && mb_stripos($title, $term, 0, 'UTF-8') === false)) {
            return [];
        }

        return [['id' => WordPressLatestPosts::ID, 'title' => $title, 'meta' => '/']];
    }

    public function slugs(string $picks, array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }

        $rows = match ($picks) {
            'article', 'menuitem' => $this->read(
                'SELECT `ID` AS `id`, `post_name` AS `slug` FROM `' . $this->db->prefix . 'posts` WHERE `ID` IN (' . implode(', ', $ids) . ')'
            ),
            'category', 'tag' => $this->read(
                'SELECT `term_id` AS `id`, `slug` FROM `' . $this->db->prefix . 'terms` WHERE `term_id` IN (' . implode(', ', $ids) . ')'
            ),
            default => [],
        };

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = urldecode((string) $row['slug']);
        }

        return $out;
    }

    public function carrying(string $picks, array $slugs): array
    {
        $out = [];
        foreach ($slugs as $slug) {
            $out[$slug] = [];
        }
        if ($slugs === []) {
            return $out;
        }
        $asStored = [];
        foreach ($slugs as $slug) {
            $asStored[sanitize_title($slug)][] = $slug;
        }
        $stored = array_map('strval', array_keys($asStored));

        $rows = match ($picks) {
            'article'  => $this->postsCarrying($this->contentTypes(), $stored),
            'menuitem' => $this->postsCarrying([self::PAGE], $stored),
            'category' => $this->termsCarrying($this->taxonomies(true), $stored),
            'tag'      => $this->termsCarrying($this->taxonomies(false), $stored),
            default    => [],
        };
        foreach ($rows as $row) {
            foreach ($asStored[(string) $row['slug']] ?? [] as $slug) {
                $out[$slug][] = (int) $row['id'];
            }
        }

        return $out;
    }

    /**
     * @phpstan-param list<string> $types
     * @phpstan-param list<string> $slugs
     * @phpstan-return list<array<string,mixed>>
     */
    private function postsCarrying(array $types, array $slugs): array
    {
        if ($types === []) {
            return [];
        }

        return $this->read($this->db->prepare(
            'SELECT `ID` AS `id`, `post_name` AS `slug` FROM `' . $this->db->prefix . 'posts` WHERE `post_type` IN (' . self::placeholders($types) . ')'
                . ' AND `post_status` IN (' . self::placeholders(self::LIVE_STATUSES) . ') AND `post_name` IN (' . self::placeholders($slugs) . ')',
            ...$types,
            ...self::LIVE_STATUSES,
            ...$slugs
        ));
    }

    /**
     * @phpstan-param list<string> $taxonomies
     * @phpstan-param list<string> $slugs
     * @phpstan-return list<array<string,mixed>>
     */
    private function termsCarrying(array $taxonomies, array $slugs): array
    {
        if ($taxonomies === []) {
            return [];
        }

        return $this->read($this->db->prepare(
            'SELECT `t`.`term_id` AS `id`, `t`.`slug` AS `slug` FROM `' . $this->db->prefix . 'terms` AS `t` INNER JOIN `' . $this->db->prefix
                . 'term_taxonomy` AS `tt` ON `tt`.`term_id` = `t`.`term_id` WHERE `tt`.`taxonomy` IN (' . self::placeholders($taxonomies) . ') AND `t`.`slug` IN (' . self::placeholders($slugs) . ')',
            ...$taxonomies,
            ...$slugs
        ));
    }

    /**
     * @phpstan-param list<string> $types
     * @phpstan-return list<array{id:int,title:string,meta:string}>
     */
    private function posts(array $types, string $term, bool $withPath): array
    {
        if ($types === []) {
            return [];
        }
        $where = [
            '`post_type` IN (' . self::placeholders($types) . ')',
            '`post_status` IN (' . self::placeholders(self::LIVE_STATUSES) . ')',
        ];
        $args = [...$types, ...self::LIVE_STATUSES];
        if ($term !== '') {
            $where[] = '`post_title` LIKE %s';
            $args[]  = '%' . $this->db->esc_like($term) . '%';
        }
        $args[] = self::LIMIT;

        $rows = $this->read($this->db->prepare(
            'SELECT `ID` AS `id`, `post_title` AS `title`, `post_name` AS `slug`, `post_parent` AS `parent` FROM `' . $this->db->prefix . 'posts` WHERE '
                . implode(' AND ', $where) . ' ORDER BY `post_title` ASC LIMIT %d',
            ...$args
        ));
        $paths = $withPath ? $this->pagePaths($rows) : [];

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id'    => (int) $row['id'],
                'title' => (string) $row['title'],
                'meta'  => $paths[(int) $row['id']] ?? (string) $row['slug'],
            ];
        }

        return $out;
    }

    /**
     * @phpstan-param list<string> $taxonomies
     * @phpstan-return list<array{id:int,title:string,meta:string}>
     */
    private function terms(array $taxonomies, string $term): array
    {
        if ($taxonomies === []) {
            return [];
        }
        $where = ['`tt`.`taxonomy` IN (' . self::placeholders($taxonomies) . ')'];
        $args  = $taxonomies;
        if ($term !== '') {
            $where[] = '`t`.`name` LIKE %s';
            $args[]  = '%' . $this->db->esc_like(esc_html($term)) . '%';
        }
        $args[] = self::LIMIT;

        $rows  = $this->read($this->db->prepare(
            'SELECT `t`.`term_id` AS `id`, `t`.`name` AS `title`, `t`.`slug` AS `slug`, `tt`.`parent` AS `parent` FROM `' . $this->db->prefix . 'terms` AS `t` INNER JOIN `'
                . $this->db->prefix . 'term_taxonomy` AS `tt` ON `tt`.`term_id` = `t`.`term_id` WHERE ' . implode(' AND ', $where) . ' ORDER BY `t`.`name` ASC LIMIT %d',
            ...$args
        ));
        $paths = $this->termPaths($rows);

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id'    => (int) $row['id'],
                'title' => self::termName((string) $row['title']),
                'meta'  => $paths[(int) $row['id']] ?? (string) $row['slug'],
            ];
        }

        return $out;
    }

    /**
     * @phpstan-param list<string> $types
     * @phpstan-param list<int> $ids
     * @phpstan-return array<int,string>
     */
    private function postTitles(array $types, array $ids): array
    {
        if ($types === []) {
            return [];
        }
        $rows = $this->read($this->db->prepare(
            'SELECT `ID` AS `id`, `post_title` AS `title` FROM `' . $this->db->prefix . 'posts` WHERE `post_type` IN (' . self::placeholders($types) . ') AND `ID` IN (' . implode(', ', $ids) . ')',
            ...$types
        ));
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = (string) $row['title'];
        }

        return $out;
    }

    /**
     * @phpstan-param list<string> $taxonomies
     * @phpstan-param list<int> $ids
     * @phpstan-return array<int,string>
     */
    private function termTitles(array $taxonomies, array $ids): array
    {
        if ($taxonomies === []) {
            return [];
        }
        $rows = $this->read($this->db->prepare(
            'SELECT `t`.`term_id` AS `id`, `t`.`name` AS `title` FROM `' . $this->db->prefix . 'terms` AS `t` INNER JOIN `' . $this->db->prefix
                . 'term_taxonomy` AS `tt` ON `tt`.`term_id` = `t`.`term_id` WHERE `tt`.`taxonomy` IN (' . self::placeholders($taxonomies) . ') AND `t`.`term_id` IN (' . implode(', ', $ids) . ')',
            ...$taxonomies
        ));
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = self::termName((string) $row['title']);
        }

        return $out;
    }

    /**
     * @phpstan-param list<array<string,mixed>> $rows
     * @phpstan-return array<int,string> page => its slugs from the top page down, as its address carries them
     */
    private function pagePaths(array $rows): array
    {
        return $this->paths($rows, fn (array $ids): array => $this->read(
            'SELECT `ID` AS `id`, `post_name` AS `slug`, `post_parent` AS `parent` FROM `' . $this->db->prefix . 'posts` WHERE `ID` IN (' . implode(', ', $ids) . ')'
        ));
    }

    /**
     * @phpstan-param list<array<string,mixed>> $rows
     * @phpstan-return array<int,string> term => its slugs from the top term down
     */
    private function termPaths(array $rows): array
    {
        return $this->paths($rows, fn (array $ids): array => $this->read(
            'SELECT `t`.`term_id` AS `id`, `t`.`slug` AS `slug`, `tt`.`parent` AS `parent` FROM `' . $this->db->prefix . 'terms` AS `t` INNER JOIN `' . $this->db->prefix
                . 'term_taxonomy` AS `tt` ON `tt`.`term_id` = `t`.`term_id` WHERE `t`.`term_id` IN (' . implode(', ', $ids) . ')'
        ));
    }

    /**
     * @phpstan-param list<array<string,mixed>> $rows each with id, slug and parent
     * @phpstan-param \Closure(list<int>):list<array<string,mixed>> $parentsOf
     * @phpstan-return array<int,string>
     */
    private function paths(array $rows, \Closure $parentsOf): array
    {
        $known = [];
        foreach ($rows as $row) {
            $known[(int) $row['id']] = ['slug' => (string) $row['slug'], 'parent' => (int) $row['parent']];
        }
        for ($depth = 0; $depth < 32; $depth++) {
            $missing = [];
            foreach ($known as $node) {
                if ($node['parent'] > 0 && !isset($known[$node['parent']])) {
                    $missing[$node['parent']] = $node['parent'];
                }
            }
            if ($missing === []) {
                break;
            }
            foreach ($parentsOf(array_values($missing)) as $row) {
                $known[(int) $row['id']] = ['slug' => (string) $row['slug'], 'parent' => (int) $row['parent']];
            }
            foreach ($missing as $id) {
                $known[$id] ??= ['slug' => '', 'parent' => 0];
            }
        }

        $out = [];
        foreach ($rows as $row) {
            $slugs = [];
            $seen  = [];
            for ($id = (int) $row['id']; $id > 0 && isset($known[$id]) && !isset($seen[$id]); $id = $known[$id]['parent']) {
                $seen[$id] = true;
                array_unshift($slugs, $known[$id]['slug']);
            }
            $out[(int) $row['id']] = implode('/', array_filter($slugs, static fn (string $slug): bool => $slug !== ''));
        }

        return $out;
    }

    /** @phpstan-return list<string> */
    private function contentTypes(): array
    {
        return array_values(array_filter(
            array_map('strval', array_values(get_post_types(['public' => true], 'names'))),
            static fn (string $type): bool => !\in_array($type, self::LEFT_OUT_TYPES, true) && is_post_type_viewable($type)
        ));
    }

    /** @phpstan-return list<string> */
    private function taxonomies(bool $hierarchical): array
    {
        return array_values(array_filter(
            array_map('strval', array_values(get_taxonomies(['public' => true], 'names'))),
            static fn (string $taxonomy): bool => !\in_array($taxonomy, self::LEFT_OUT_TAXONOMIES, true)
                && is_taxonomy_viewable($taxonomy)
                && is_taxonomy_hierarchical($taxonomy) === $hierarchical
        ));
    }

    /** @phpstan-return list<array<string,mixed>> */
    private function read(string $sql): array
    {
        $rows = $this->db->get_results($sql, 'ARRAY_A');
        if ($this->db->last_error !== '') {
            throw new \RuntimeException('the picker could not read the site\'s content: ' . esc_html($this->db->last_error));
        }

        return \is_array($rows) ? array_values($rows) : [];
    }

    /** @phpstan-param list<string> $values */
    private static function placeholders(array $values): string
    {
        return implode(', ', array_fill(0, \count($values), '%s'));
    }

    private static function termName(string $stored): string
    {
        return html_entity_decode($stored, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
