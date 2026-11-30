<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

use AiBoost\V1\Core\Page\KeptOutPagesPort;
use AiBoost\V1\Core\Sitemap\SitemapExclusionsPort;

final class WooCommerceKeptOutPages implements SitemapExclusionsPort, KeptOutPagesPort
{
    public const SOURCE = 'woocommerce-pages';

    public const REASON = 'shop_page';

    private const PAGES = ['cart', 'checkout', 'myaccount'];

    /** @phpstan-var list<array{link:string,address:string,robots:string,home:bool}>|null */
    private ?array $pages = null;

    /** @phpstan-param (\Closure():?WordPressEveryLanguage)|null $languages the read WordPressContainer::sitemapSource() hands the sitemap */
    public function __construct(private readonly ?\Closure $languages = null)
    {
    }

    public function addresses(): array
    {
        return array_column(array_filter($this->pages(), static fn (array $page): bool => !$page['home']), 'address');
    }

    public function reason(): string
    {
        return self::REASON;
    }

    public function robotsByLink(): array
    {
        return array_column($this->pages(), 'robots', 'link');
    }

    /** @phpstan-return list<array{link:string,address:string,robots:string,home:bool}> */
    private function pages(): array
    {
        return $this->pages ??= $this->read();
    }

    /** @phpstan-return list<array{link:string,address:string,robots:string,home:bool}> */
    private function read(): array
    {
        if (!\function_exists('wc_get_page_id')) {
            return [];
        }

        $robots    = self::theirRobots();
        $homes     = get_option('show_on_front') === 'page' ? self::translations((int) get_option('page_on_front')) : [];
        $languages = $this->languages === null ? null : ($this->languages)();
        $listed    = $languages === null ? [] : $languages->read(fn (): array => $this->permalinks());
        $out       = [];
        foreach ($this->permalinks() as $id => $loc) {
            foreach (array_unique([$loc, $listed[$id] ?? $loc]) as $address) {
                $out[] = ['link' => '?page_id=' . $id, 'address' => $address, 'robots' => $robots, 'home' => \in_array($id, $homes, true)];
            }
        }

        return $out;
    }

    /** @phpstan-return array<int,string> each kept-out page and each of its translations, by post id, at its permalink */
    private function permalinks(): array
    {
        $out = [];
        foreach (self::PAGES as $name) {
            foreach (self::translations((int) wc_get_page_id($name)) as $id) {
                $post = get_post($id);
                $loc  = $post instanceof \WP_Post ? (string) get_permalink($post) : '';
                if ($loc !== '') {
                    $out[$id] = $loc;
                }
            }
        }

        return $out;
    }

    /** @phpstan-return list<int> the page and its versions in the other languages the site's language plugin links to it */
    private static function translations(int $id): array
    {
        if ($id <= 0) {
            return [];
        }
        $ids = [$id];
        if (\function_exists('pll_get_post_translations')) {
            $ids = [...$ids, ...array_map('intval', array_values((array) pll_get_post_translations($id)))];
        }
        $active = apply_filters('wpml_active_languages', null, ['skip_missing' => 0]);
        foreach (\is_array($active) ? $active : [] as $code => $language) {
            $version = apply_filters('wpml_object_id', $id, 'page', false, (string) (((array) $language)['code'] ?? $code));
            $ids[]   = is_numeric($version) ? (int) $version : 0;
        }

        return array_values(array_unique(array_filter($ids, static fn (int $one): bool => $one > 0)));
    }

    private static function theirRobots(): string
    {
        if (has_filter('wp_robots', 'wc_page_no_robots') === false) {
            return '';
        }

        return implode(', ', ['noindex', (string) get_option('blog_public') === '0' ? 'nofollow' : 'follow']);
    }
}
