<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Cms\ArticleFacts;
use AiBoost\V1\Core\Cms\BreadcrumbStep;
use AiBoost\V1\Core\Cms\EntityContentPort;
use AiBoost\V1\Core\Cms\EntityFacts;
use AiBoost\V1\Core\Cms\FeaturedImagePort;
use AiBoost\V1\Core\Cms\SocialContentPort;
use AiBoost\V1\Core\Cms\SocialOverrides;

defined('ABSPATH') or die;

final class WordPressContent implements SocialContentPort, EntityContentPort, FeaturedImagePort
{
    public const SCHEMA_TYPE_META = '_aiboost_schema_type';

    public const BLOG_POSTING = 'BlogPosting';

    public const ARTICLE = 'Article';

    private const ARTICLE_TYPES = ['post', 'page'];

    /** @var array<int,?ArticleFacts> */
    private array $facts = [];

    public function __construct(private readonly WordPressImageReference $images = new WordPressImageReference(), private readonly ?WordPressSharedValues $shared = null)
    {
    }

    public static function articlePost(int $postId): ?\WP_Post
    {
        $post = $postId > 0 ? get_post($postId) : null;
        if (!$post instanceof \WP_Post || !self::visibleToAGuest($post) || !\in_array($post->post_type, self::ARTICLE_TYPES, true)) {
            return null;
        }

        return $post;
    }

    public static function sharedPost(int $postId): ?\WP_Post
    {
        $post = $postId > 0 ? get_post($postId) : null;
        if (!$post instanceof \WP_Post || !self::visibleToAGuest($post) || !\in_array($post->post_type, WordPressPostBox::postTypes(), true)) {
            return null;
        }

        return $post;
    }

    public static function visibleToAGuest(\WP_Post $post): bool
    {
        return $post->post_status === 'publish' && $post->post_password === '';
    }

    public function articleFacts(int $articleId): ?ArticleFacts
    {
        if (\array_key_exists($articleId, $this->facts)) {
            return $this->facts[$articleId];
        }

        $post = self::articlePost($articleId);
        if ($post === null) {
            return $this->facts[$articleId] = null;
        }

        $published = self::utc($post->post_date_gmt);

        return $this->facts[$articleId] = new ArticleFacts(
            id:            $post->ID,
            title:         WordPressPageDescription::text($post->post_title),
            description:   WordPressPageDescription::ofPost($post),
            imageUrl:      $this->featuredImage($post),
            publishedAt:   $published,
            modifiedAt:    self::notBefore(self::utc($post->post_modified_gmt), $published),
            authorName:    self::displayName((int) $post->post_author),
            categoryName:  $post->post_type === 'post' ? (string) WordPressRequest::mainCategory($post->ID)?->name : '',
            createdAt:     $published,
            isBlogPosting: self::isBlogPosting($post),
        );
    }

    public function breadcrumbTrail(): array
    {
        $queried = get_queried_object();
        if (is_front_page()) {
            return [];
        }

        if ($queried instanceof \WP_Term) {
            return $this->termChain($queried);
        }

        if (!$queried instanceof \WP_Post || is_attachment()) {
            return [];
        }

        $steps = [];
        $main  = WordPressRequest::mainTerm($queried);
        if ($main !== null) {
            $steps = $this->termChain($main);
        } else {
            foreach (array_reverse(get_post_ancestors($queried)) as $ancestorId) {
                $ancestor = get_post((int) $ancestorId);
                if ($ancestor instanceof \WP_Post && self::visibleToAGuest($ancestor)) {
                    $steps[] = new BreadcrumbStep(WordPressPageDescription::text($ancestor->post_title), (string) get_permalink($ancestor));
                }
            }
        }
        $steps[] = new BreadcrumbStep(WordPressPageDescription::text($queried->post_title), (string) get_permalink($queried));

        return $steps;
    }

    public function homeUrl(): string
    {
        return home_url('/');
    }

    public function socialOverrides(int $articleId): ?SocialOverrides
    {
        if ($this->shared === null || self::sharedPost($articleId) === null) {
            return null;
        }

        return $this->shared->socialOverrides($articleId);
    }

    public function featuredImageOf(int $itemId): string
    {
        $post = self::sharedPost($itemId);

        return $post === null ? '' : $this->featuredImage($post);
    }

    public function articleTags(int $articleId): array
    {
        if (self::articlePost($articleId) === null) {
            return [];
        }

        $tags = get_the_terms($articleId, 'post_tag');
        if (!\is_array($tags)) {
            return [];
        }

        $out = [];
        foreach ($tags as $tag) {
            $name = WordPressPageDescription::text($tag->name);
            if ($name !== '') {
                $out[(int) $tag->term_id] = $name;
            }
        }

        return $out;
    }

    public function entityFacts(string $kind, int $id): ?EntityFacts
    {
        $term = self::readableTerm($kind, $id);
        if ($term === null) {
            return null;
        }

        $facts = new EntityFacts(
            kind:        $kind,
            id:          $id,
            title:       WordPressPageDescription::text($term->name),
            description: WordPressPageDescription::ofTerm($term),
        );

        return $facts->isEmpty() ? null : $facts;
    }

    public function entityOverrides(string $kind, int $id): ?EntityFacts
    {
        if ($this->shared === null || self::readableTerm($kind, $id) === null) {
            return null;
        }

        $facts = $this->shared->entityOverrides($kind, $id);

        return $facts->isEmpty() ? null : $facts;
    }

    private static function readableTerm(string $kind, int $id): ?\WP_Term
    {
        if ($id <= 0 || !\in_array($kind, [EntityFacts::KIND_CATEGORY, EntityFacts::KIND_TAG], true)) {
            return null;
        }

        $term = get_term($id);
        if (!$term instanceof \WP_Term || !is_taxonomy_viewable($term->taxonomy)) {
            return null;
        }

        return is_taxonomy_hierarchical($term->taxonomy) === ($kind === EntityFacts::KIND_CATEGORY) ? $term : null;
    }

    /** @phpstan-return list<BreadcrumbStep> */
    private function termChain(\WP_Term $term): array
    {
        $steps = [];
        foreach ([...array_reverse(get_ancestors((int) $term->term_id, $term->taxonomy, 'taxonomy')), (int) $term->term_id] as $termId) {
            $step = get_term((int) $termId, $term->taxonomy);
            if (!$step instanceof \WP_Term) {
                continue;
            }
            $link    = get_term_link($step);
            $steps[] = new BreadcrumbStep(WordPressPageDescription::text($step->name), \is_string($link) ? $link : '');
        }

        return $steps;
    }

    private function featuredImage(\WP_Post $post): string
    {
        $attachment = (int) get_post_thumbnail_id($post);

        return $attachment > 0 ? $this->images->clean((string) $attachment) : '';
    }

    private static function isBlogPosting(\WP_Post $post): bool
    {
        return match (trim((string) get_post_meta($post->ID, self::SCHEMA_TYPE_META, true))) {
            self::BLOG_POSTING => true,
            self::ARTICLE      => false,
            default            => $post->post_type === 'post',
        };
    }

    public static function displayName(int $userId): string
    {
        $user = $userId > 0 ? get_userdata($userId) : false;

        return $user instanceof \WP_User ? WordPressPageDescription::text($user->display_name) : '';
    }

    private static function utc(string $gmt): string
    {
        $gmt = trim($gmt);
        if ($gmt === '' || str_starts_with($gmt, '0000-00-00')) {
            return '';
        }

        try {
            return (new \DateTimeImmutable($gmt, new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        } catch (\Throwable) {
            return '';
        }
    }

    private static function notBefore(string $date, string $floor): string
    {
        return $date === '' || ($floor !== '' && strtotime($date) < strtotime($floor)) ? $floor : $date;
    }
}
