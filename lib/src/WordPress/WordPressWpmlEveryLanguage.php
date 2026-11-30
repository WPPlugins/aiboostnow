<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class WordPressWpmlEveryLanguage implements WordPressEveryLanguage
{
    /** @phpstan-var array<int,string> */
    private array $fronts = [];

    public static function ifLoaded(): ?self
    {
        return \defined('ICL_SITEPRESS_VERSION') ? new self() : null;
    }

    public function read(\Closure $read): mixed
    {
        $own    = static fn (): bool => false;
        $whole  = static fn (): bool => true;
        $front  = fn (mixed $link, mixed $id): string => $this->fronts[(int) $id] ?? (string) $link;
        $root   = static fn (mixed $inLanguage, mixed $asked): string => (string) $asked;
        add_filter('wpml_use_permalink_of_post_translation', $own, PHP_INT_MAX);
        add_filter('wpml_bypass_term_query_id_adjustment', $whole, PHP_INT_MAX);
        add_filter('page_link', $front, PHP_INT_MAX, 2);
        add_filter('wpml_get_home_url', $root, PHP_INT_MAX, 2);
        try {
            $this->fronts = $this->frontPages();

            return $read();
        } finally {
            remove_filter('wpml_use_permalink_of_post_translation', $own, PHP_INT_MAX);
            remove_filter('wpml_bypass_term_query_id_adjustment', $whole, PHP_INT_MAX);
            remove_filter('page_link', $front, PHP_INT_MAX);
            remove_filter('wpml_get_home_url', $root, PHP_INT_MAX);
        }
    }

    /** @phpstan-return array<int,string> each version of the front page => its language's home, which WPML serves it at */
    private function frontPages(): array
    {
        $front = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;
        if ($front <= 0) {
            return [];
        }
        $active = apply_filters('wpml_active_languages', null, ['skip_missing' => 0]);
        $out    = [];
        foreach (\is_array($active) ? $active : [] as $code => $language) {
            $code    = (string) (((array) $language)['code'] ?? $code);
            $version = apply_filters('wpml_object_id', $front, 'page', false, $code);
            if (is_numeric($version) && (int) $version > 0) {
                $out[(int) $version] = (string) apply_filters('wpml_permalink', home_url('/'), $code);
            }
        }

        return $out;
    }
}
