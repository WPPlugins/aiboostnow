<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class WordPressPageDescription
{
    public const META_KEY = '_aiboost_description';

    public static function ofThePage(?\WP_Post $pageOfTheList = null): string
    {
        $queried = get_queried_object();

        if (is_front_page()) {
            $own = $queried instanceof \WP_Post ? self::ofPost($queried) : '';

            return $own !== '' ? $own : self::text((string) get_bloginfo('description'));
        }

        if (is_singular() && !is_attachment() && $queried instanceof \WP_Post) {
            return self::ofPost($queried);
        }

        if ((is_category() || is_tag() || is_tax()) && $queried instanceof \WP_Term) {
            return self::ofTerm($queried);
        }

        return $pageOfTheList === null ? '' : self::ofPost($pageOfTheList);
    }

    public static function ofTerm(\WP_Term $term): string
    {
        $own = self::text((string) get_term_meta((int) $term->term_id, self::META_KEY, true));

        return $own !== '' ? $own : self::text($term->description);
    }

    public static function ofPost(\WP_Post $post): string
    {
        $own = self::text((string) get_post_meta((int) $post->ID, self::META_KEY, true));
        if ($own !== '' || $post->post_password !== '') {
            return $own;
        }

        return self::text($post->post_excerpt);
    }

    public static function text(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
