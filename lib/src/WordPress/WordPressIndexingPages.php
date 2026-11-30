<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Page\IndexingPagesPort;
use AiBoost\V1\Core\Sitemap\SitemapItem;

defined('ABSPATH') or die;

final class WordPressIndexingPages implements IndexingPagesPort
{
    public const LIMIT = 500;

    public function __construct(
        private readonly WordPressSitemapSource $source,
        private readonly string $basePath
    ) {
    }

    public function menuItems(): array
    {
        $pages     = $this->source->pages();
        $truncated = \count($pages) > self::LIMIT;

        $out = [];
        foreach (\array_slice($pages, 0, self::LIMIT) as $page) {
            $out[] = [
                'id'     => $page->id,
                'title'  => $page->title,
                'path'   => $this->pathOf($page),
                'link'   => '?page_id=' . $page->id,
                'robots' => $page->robots,
                'sef'    => '',
            ];
        }

        return ['items' => $out, 'truncated' => $truncated, 'total' => \count($out)];
    }

    private function pathOf(SitemapItem $page): string
    {
        $path  = (string) wp_parse_url($page->loc, PHP_URL_PATH);
        $query = (string) wp_parse_url($page->loc, PHP_URL_QUERY);
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, \strlen($this->basePath));
        }

        return ($path === '' ? '/' : $path) . ($query === '' ? '' : '?' . $query);
    }
}
