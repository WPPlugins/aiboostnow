<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Sitemap\SitemapDate;
use AiBoost\V1\Core\Sitemap\SitemapImage;
use AiBoost\V1\Core\Sitemap\SitemapItem;
use AiBoost\V1\Core\Sitemap\SitemapSourcePort;

defined('ABSPATH') or die;

final class WordPressSitemapSource implements SitemapSourcePort
{
    public const BATCH = 500;

    private const PAGE = 'page';

    private const POST = 'post';

    private const LEFT_OUT_TYPES = ['attachment', self::PAGE];

    private const LEFT_OUT_TAXONOMIES = ['post_format'];

    private const COLUMNS = '`ID`, `post_author`, `post_date`, `post_date_gmt`, `post_title`, `post_excerpt`, `post_status`, `post_password`, `post_name`, `post_modified`, `post_modified_gmt`, `post_parent`, `guid`, `menu_order`, `post_type`';

    private const NEVER = '0000-00-00 00:00:00';

    /** @phpstan-var ?list<string> */
    private ?array $taxonomies = null;

    /** @phpstan-var array<string,list<string>> */
    private array $categoryTaxonomies = [];

    /** @phpstan-var array<string,true> the addresses post types show their archives at, in the language being read */
    private array $archives = [];

    private readonly ?WordPressEveryLanguage $languages;

    public function __construct(private readonly \wpdb $db, ?WordPressEveryLanguage $languages = null)
    {
        $this->languages = $languages ?? WordPressWpmlEveryLanguage::ifLoaded();
    }

    public function baseUrl(): string
    {
        return rtrim(home_url(), '/');
    }

    public function siteName(): string
    {
        return trim(get_bloginfo('name'));
    }

    public function siteLanguage(): string
    {
        return str_replace('_', '-', get_locale());
    }

    public function items(): array
    {
        return $this->inEveryLanguage(fn (): array => [
            ...$this->homepage(),
            ...$this->posts($this->contentTypes()),
            ...$this->terms(),
            ...$this->posts($this->pageTypes()),
        ]);
    }

    public function pageItems(string $kind, int $id): array
    {
        $own = $id <= 0 ? [] : $this->inEveryLanguage(fn (): array => match ($kind) {
            SitemapItem::KIND_ARTICLE                        => array_values(array_filter($this->posts([...$this->contentTypes(), ...$this->pageTypes()], [$id]), static fn (SitemapItem $item): bool => $item->contentIdentity()[0] === SitemapItem::KIND_ARTICLE)),
            SitemapItem::KIND_MENU                           => $this->posts($this->pageTypes(), [$id]),
            SitemapItem::KIND_CATEGORY, SitemapItem::KIND_TAG => array_values(array_filter($this->terms($id), static fn (SitemapItem $item): bool => $item->kind === $kind)),
            default                                          => [],
        });

        return [...$this->homepage(), ...$own];
    }

    /** @phpstan-return list<SitemapItem> the pages a guest can see, which stand where Joomla's menu items stand */
    public function pages(): array
    {
        return $this->inEveryLanguage(fn (): array => $this->posts($this->pageTypes()));
    }

    /**
     * @phpstan-param list<int> $termIds
     * @phpstan-return list<SitemapItem> the content a guest can see, filed under these terms or the terms below them, published at or after the moment given
     */
    public function contentUnder(array $termIds, string $taxonomy, \DateTimeImmutable $since): array
    {
        return $this->inEveryLanguage(fn (): array => $this->filedUnder($termIds, $taxonomy, $since));
    }

    /**
     * @phpstan-param \Closure():list<SitemapItem> $read
     * @phpstan-return list<SitemapItem>
     */
    private function inEveryLanguage(\Closure $read): array
    {
        return $this->languages === null ? $read() : $this->languages->read($read);
    }

    /**
     * @phpstan-param list<int> $termIds
     * @phpstan-return list<SitemapItem>
     */
    private function filedUnder(array $termIds, string $taxonomy, \DateTimeImmutable $since): array
    {
        $scope = [];
        foreach ($termIds as $termId) {
            $children = get_term_children($termId, $taxonomy);
            $scope    = [...$scope, $termId, ...(\is_array($children) ? array_map('intval', $children) : [])];
        }
        if ($scope === []) {
            return [];
        }
        $ids = get_objects_in_term(array_values(array_unique($scope)), $taxonomy);
        if (!\is_array($ids) || $ids === []) {
            return [];
        }

        return $this->posts($this->contentTypes(), array_map('intval', $ids), $since->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
    }

    /** @phpstan-return list<SitemapItem> */
    private function homepage(): array
    {
        $base = $this->baseUrl();
        if ($base === '') {
            return [];
        }
        $front = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;

        return [new SitemapItem(
            kind:      SitemapItem::KIND_HOMEPAGE,
            id:        0,
            loc:       $base . '/',
            opensKind: $front > 0 ? SitemapItem::KIND_MENU : '',
            opensId:   $front,
            robots:    WordPressPageRobots::of(SitemapItem::KIND_MENU, $front),
        )];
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
    private function pageTypes(): array
    {
        return is_post_type_viewable(self::PAGE) ? [self::PAGE] : [];
    }

    /**
     * @phpstan-param list<string> $types
     * @phpstan-param list<int>|null $only
     * @phpstan-return list<SitemapItem>
     */
    private function posts(array $types, ?array $only = null, string $publishedSince = ''): array
    {
        if ($types === [] || $only === []) {
            return [];
        }
        $where = ['`post_status` = %s', "`post_password` = ''", '`post_type` IN (' . implode(', ', array_fill(0, \count($types), '%s')) . ')', '`ID` > %d'];
        $args  = ['publish', ...$types];
        if ($only !== null) {
            $where[] = '`ID` IN (' . implode(', ', array_map('intval', $only)) . ')';
        }
        if ($publishedSince !== '') {
            $where[] = '`post_date_gmt` >= %s';
        }

        $this->archives = \in_array(self::PAGE, $types, true) ? $this->archiveAddresses() : [];
        $items          = [];
        $after          = 0;
        do {
            $rows = $this->db->get_results($this->db->prepare(
                'SELECT ' . self::COLUMNS . ' FROM `' . $this->db->prefix . 'posts` WHERE ' . implode(' AND ', $where) . ' ORDER BY `ID` ASC LIMIT %d',
                ...[...$args, $after, ...($publishedSince !== '' ? [$publishedSince] : []), self::BATCH]
            ), 'ARRAY_A');
            $this->refuseAFailedRead();
            $rows = \is_array($rows) ? $rows : [];
            if ($rows === []) {
                break;
            }
            array_push($items, ...$this->batch(array_map(static fn (array $row): \WP_Post => new \WP_Post((object) $row), $rows)));
            $after = (int) $rows[\count($rows) - 1]['ID'];
            if (\count($rows) === self::BATCH) {
                self::letTheBatchGo();
            }
        } while (\count($rows) === self::BATCH);

        return $items;
    }

    /**
     * @phpstan-param list<\WP_Post> $posts
     * @phpstan-return list<SitemapItem>
     */
    private function batch(array $posts): array
    {
        $byType = [];
        foreach ($posts as $post) {
            $byType[$post->post_type][] = (int) $post->ID;
        }
        foreach ($byType as $type => $ids) {
            update_object_term_cache($ids, (string) $type);
        }
        update_postmeta_cache(array_map(static fn (\WP_Post $post): int => (int) $post->ID, $posts));
        $thumbnails = $this->thumbnailsOf(array_map(static fn (\WP_Post $post): int => (int) $post->ID, $posts));

        $items = [];
        foreach ($posts as $post) {
            $item = $this->postItem($post, $thumbnails[(int) $post->ID] ?? 0);
            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @phpstan-param list<int> $ids
     * @phpstan-return array<int,int> post => its featured image
     */
    private function thumbnailsOf(array $ids): array
    {
        $rows = $this->db->get_results(
            'SELECT `post_id`, `meta_value` FROM `' . $this->db->prefix . "postmeta` WHERE `meta_key` = '_thumbnail_id' AND `post_id` IN (" . implode(', ', array_map('intval', $ids)) . ')',
            'ARRAY_A'
        );
        $this->refuseAFailedRead();
        $out = [];
        foreach (\is_array($rows) ? $rows : [] as $row) {
            if ((int) $row['meta_value'] > 0) {
                $out[(int) $row['post_id']] = (int) $row['meta_value'];
            }
        }
        if ($out !== []) {
            _prime_post_caches(array_values(array_unique($out)), false, true);
        }

        return $out;
    }

    private function postItem(\WP_Post $post, int $thumbnail): ?SitemapItem
    {
        $loc = self::filledIn((string) get_permalink($post), 'post_type', (string) $post->post_type);
        if ($loc === '') {
            return null;
        }
        $title = (string) $post->post_title;
        $image = $thumbnail > 0 ? wp_get_attachment_url($thumbnail) : false;
        $image = \is_string($image) ? SitemapImage::of($image, $title) : null;

        $kind  = $post->post_type === self::PAGE ? SitemapItem::KIND_MENU : SitemapItem::KIND_ARTICLE;
        $opens = $kind === SitemapItem::KIND_MENU && (int) $post->ID !== (int) get_option('page_for_posts', 0) && !isset($this->archives[rtrim($loc, '/')]);

        return new SitemapItem(
            kind:         $kind,
            id:           (int) $post->ID,
            loc:          $loc,
            opensKind:    $opens ? SitemapItem::KIND_ARTICLE : '',
            opensId:      $opens ? (int) $post->ID : 0,
            lastmod:      self::date((string) $post->post_modified_gmt, (string) $post->post_date_gmt),
            title:        $title,
            images:       $image === null ? [] : [$image],
            published:    self::date((string) $post->post_date_gmt),
            containerIds: $this->containersOf($post),
            description:  wp_strip_all_tags((string) $post->post_excerpt),
            robots:       WordPressPageRobots::of($kind, (int) $post->ID),
        );
    }

    /** @phpstan-return list<int> */
    private function containersOf(\WP_Post $post): array
    {
        $out = [];
        foreach ($this->categoryTaxonomiesOf((string) $post->post_type) as $taxonomy) {
            $terms = get_the_terms($post, $taxonomy);
            foreach (\is_array($terms) ? $terms : [] as $term) {
                array_push($out, (int) $term->term_id, ...array_map('intval', get_ancestors((int) $term->term_id, $taxonomy, 'taxonomy')));
            }
        }

        return array_values(array_unique($out));
    }

    /** @phpstan-return array<string,true> where each post type with an archive shows it, as WooCommerce shows its products at the shop page's address: a page standing there lists posts, so it is no article and has no copy; posts are left to page_for_posts, since WordPress names the home address as their archive when no posts page is chosen */
    private function archiveAddresses(): array
    {
        $out = [];
        foreach (array_diff($this->contentTypes(), [self::POST]) as $type) {
            $link = get_post_type_archive_link($type);
            if (\is_string($link) && $link !== '') {
                $out[rtrim($link, '/')] = true;
            }
        }

        return $out;
    }

    /** @phpstan-return list<string> the taxonomies that hold categories this post type is filed under: WordPress primes only those, so asking for another costs a query a post */
    private function categoryTaxonomiesOf(string $type): array
    {
        return $this->categoryTaxonomies[$type] ??= array_values(array_intersect(
            array_values(array_filter($this->taxonomies(), 'is_taxonomy_hierarchical')),
            array_map('strval', get_object_taxonomies($type))
        ));
    }

    /** @phpstan-return list<SitemapItem> */
    private function terms(int $only = 0): array
    {
        $items = [];
        foreach ($this->taxonomies() as $taxonomy) {
            $args  = ['taxonomy' => [$taxonomy], 'hide_empty' => true, 'lang' => ''];
            $terms = get_terms($only > 0 ? $args + ['include' => [$only]] : $args);
            foreach (\is_array($terms) ? $terms : [] as $term) {
                $loc = self::termAddress($term);
                if ($loc === '') {
                    continue;
                }
                $category = is_taxonomy_hierarchical($taxonomy);
                $kind     = $category ? SitemapItem::KIND_CATEGORY : SitemapItem::KIND_TAG;
                $items[]  = new SitemapItem(
                    kind:         $kind,
                    id:           (int) $term->term_id,
                    loc:          $loc,
                    title:        (string) $term->name,
                    containerIds: $category ? [(int) $term->term_id, ...array_map('intval', get_ancestors((int) $term->term_id, $taxonomy, 'taxonomy'))] : [],
                    description:  wp_strip_all_tags((string) $term->description),
                    robots:       WordPressPageRobots::of($kind, (int) $term->term_id),
                );
            }
            if (\is_array($terms) && \count($terms) > self::BATCH) {
                self::letTheBatchGo();
            }
        }

        return $items;
    }

    private static function termAddress(\WP_Term $term): string
    {
        $loc = get_term_link($term);

        return \is_string($loc) ? self::filledIn($loc, 'taxonomy', $term->taxonomy) : '';
    }

    /**
     * @phpstan-param 'post_type'|'taxonomy' $kind
     * @phpstan-return string the address with the `%<name>-slug%` a language plugin files a translatable type or taxonomy under filled in with the base it serves the name under in the default language, which that plugin does only at `parse_request`; '' when a tag nobody fills in is left, which is any `%` that does not encode a byte
     */
    private static function filledIn(string $loc, string $kind, string $name): string
    {
        $tag = '%' . $name . '-slug%';
        if (str_contains($loc, $tag)) {
            $falang = get_option('falang', []);
            $falang = \is_array($falang) ? $falang : [];
            $base   = $falang['translations'][$kind][$name][$falang['default_language'] ?? ''] ?? '';
            $loc    = str_replace($tag, \is_string($base) && trim($base) !== '' ? trim($base) : $name, $loc);
        }

        return str_contains((string) preg_replace('/%[0-9a-f]{2}/i', '', $loc), '%') ? '' : $loc;
    }

    /** @phpstan-return list<string> the taxonomies a guest can browse, those that hold categories first */
    private function taxonomies(): array
    {
        if ($this->taxonomies !== null) {
            return $this->taxonomies;
        }
        $viewable = array_values(array_filter(
            array_map('strval', array_values(get_taxonomies(['public' => true], 'names'))),
            static fn (string $taxonomy): bool => !\in_array($taxonomy, self::LEFT_OUT_TAXONOMIES, true) && is_taxonomy_viewable($taxonomy)
        ));

        return $this->taxonomies = [
            ...array_values(array_filter($viewable, 'is_taxonomy_hierarchical')),
            ...array_values(array_filter($viewable, static fn (string $taxonomy): bool => !is_taxonomy_hierarchical($taxonomy))),
        ];
    }

    private static function letTheBatchGo(): void
    {
        wp_cache_flush_runtime();
    }

    private function refuseAFailedRead(): void
    {
        if ($this->db->last_error !== '') {
            throw new \RuntimeException('the posts could not be read for the sitemap: ' . esc_html($this->db->last_error));
        }
    }

    private static function date(string ...$candidates): string
    {
        foreach ($candidates as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '' || $candidate === self::NEVER) {
                continue;
            }
            try {
                return SitemapDate::w3cUtc(new \DateTimeImmutable($candidate, new \DateTimeZone('UTC')));
            } catch (\Exception) {
                continue;
            }
        }

        return '';
    }
}
