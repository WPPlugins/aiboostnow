<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Page\OwnRobotsPort;
use AiBoost\V1\Core\Page\PageFacts;
use AiBoost\V1\Core\Page\RequestPort;
use AiBoost\V1\Core\Page\ResponseStatusPort;
use AiBoost\V1\Core\Page\SefAddressPort;
use AiBoost\V1\Core\Page\SiteShapePort;

defined('ABSPATH') or die;

final class WordPressRequest implements RequestPort, SiteShapePort, ResponseStatusPort, SefAddressPort, OwnRobotsPort
{
    public const MAIN_CATEGORY_META = '_aiboost_main_category';

    private const HOST_SHAPE = '/^(?:[a-z0-9._-]+|\[[0-9a-f:.]+\])(?::[0-9]{1,5})?$/iD';

    /** @phpstan-param array<string,mixed> $server */
    public function __construct(private readonly array $server, private readonly ?WordPressArchivePage $archivePage = null)
    {
    }

    public static function current(?WordPressArchivePage $archivePage = null): self
    {
        $server = [
            'REQUEST_URI' => isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/',
        ];
        $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
        if (preg_match(self::HOST_SHAPE, $host) === 1) {
            $server['HTTP_HOST'] = $host;
        }

        return new self($server, $archivePage);
    }

    public function basePath(): string
    {
        return rtrim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
    }

    public function path(): string
    {
        $path = (string) wp_parse_url($this->uri(), PHP_URL_PATH);
        $base = $this->basePath();
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, \strlen($base));
        }

        return '/' . ltrim($path, '/');
    }

    public function currentUrl(): string
    {
        $host = (string) ($this->server['HTTP_HOST'] ?? wp_parse_url(home_url(), PHP_URL_HOST));

        return (is_ssl() ? 'https' : 'http') . '://' . $host . $this->uri();
    }

    public function configuredSiteUrl(): string
    {
        return home_url('/');
    }

    public function sefLanguagePrefixes(): array
    {
        return [];
    }

    public function sefServedBare(): string
    {
        return '';
    }

    public function pageFacts(): PageFacts
    {
        return WordPressPageFacts::ofTheQuery($this->archivePage);
    }

    public function pageOfTheList(): ?\WP_Post
    {
        return WordPressPageFacts::pageOfTheList(get_queried_object(), $this->archivePage);
    }

    public function currentId(): int
    {
        return (int) get_queried_object_id();
    }

    public function isHomepage(): bool
    {
        return is_front_page();
    }

    public function activeLanguage(): string
    {
        return str_replace('_', '-', (string) get_locale());
    }

    public function siteDefaultLanguage(): string
    {
        return $this->activeLanguage();
    }

    public function categoryNameFor(int $entityId): string
    {
        $post = $entityId > 0 ? get_post($entityId) : null;

        return $post instanceof \WP_Post ? (string) self::mainTerm($post)?->name : '';
    }

    public static function mainTerm(\WP_Post $post): ?\WP_Term
    {
        if ($post->post_type === 'post') {
            return self::mainCategory($post->ID);
        }

        foreach (get_object_taxonomies($post->post_type) as $taxonomy) {
            if (!is_taxonomy_hierarchical($taxonomy) || !is_taxonomy_viewable($taxonomy)) {
                continue;
            }
            $terms = get_the_terms($post, $taxonomy);
            if (\is_array($terms) && $terms !== []) {
                return self::chosen(array_values($terms), $post->ID);
            }
        }

        return null;
    }

    public static function mainCategory(int $postId): ?\WP_Term
    {
        if ($postId <= 0) {
            return null;
        }

        return self::chosen(array_values(get_the_category($postId)), $postId);
    }

    /** @phpstan-param list<\WP_Term> $terms */
    private static function chosen(array $terms, int $postId): ?\WP_Term
    {
        $chosen = (int) get_post_meta($postId, self::MAIN_CATEGORY_META, true);
        foreach ($terms as $term) {
            if ((int) $term->term_id === $chosen) {
                return $term;
            }
        }

        return $terms[0] ?? null;
    }

    public function answersWithError(): bool
    {
        return is_404();
    }

    public function routesThisPageIntoItsPath(): bool
    {
        return (string) get_option('permalink_structure', '') !== '';
    }

    public function routedAddressOfThisPage(): string
    {
        $queried = get_queried_object();

        $address = match (true) {
            is_front_page()               => home_url('/'),
            $queried instanceof \WP_Post  => get_permalink($queried),
            $queried instanceof \WP_Term  => get_term_link($queried),
            $queried instanceof \WP_User  => get_author_posts_url((int) $queried->ID),
            default                       => '',
        };

        return \is_string($address) ? $address : '';
    }

    public function ownRobots(string $entityKind, int $entityId): string
    {
        if ($entityKind === 'site') {
            $front = get_queried_object();

            return $front instanceof \WP_Post ? WordPressPageRobots::of('article', (int) $front->ID) : '';
        }

        return WordPressPageRobots::of($entityKind, $entityId);
    }

    private function uri(): string
    {
        return '/' . ltrim((string) ($this->server['REQUEST_URI'] ?? '/'), '/');
    }
}
