<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Inventory\PageRobotsPort;
use AiBoost\V1\Core\Sitemap\SitemapItem;

defined('ABSPATH') or die;

final class WordPressPageRobots implements PageRobotsPort
{
    public const META_KEY = '_aiboost_robots';

    private const POST_KINDS = [SitemapItem::KIND_ARTICLE, SitemapItem::KIND_MENU];

    private const TERM_KINDS = [SitemapItem::KIND_CATEGORY, SitemapItem::KIND_TAG];

    public static function of(string $kind, int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        return match (true) {
            \in_array($kind, self::POST_KINDS, true) => trim((string) get_post_meta($id, self::META_KEY, true)),
            \in_array($kind, self::TERM_KINDS, true) => trim((string) get_term_meta($id, self::META_KEY, true)),
            default                                 => '',
        };
    }

    public static function canWrite(string $kind, int $id): bool
    {
        return $id > 0 && \in_array($kind, self::writableKinds(), true);
    }

    /** @phpstan-return list<string> */
    public static function writableKinds(): array
    {
        return [...self::POST_KINDS, ...self::TERM_KINDS];
    }

    /** @phpstan-param array<string,list<int>> $idsByKind @phpstan-return array<string,string> */
    public function read(array $idsByKind): array
    {
        $out = [];
        foreach ($idsByKind as $kind => $ids) {
            foreach (array_unique(array_map('intval', $ids)) as $id) {
                $stored = self::of($kind, $id);
                if ($stored !== '') {
                    $out[$kind . '#' . $id] = $stored;
                }
            }
        }

        return $out;
    }

    public function write(string $kind, int $id, string $robots): array
    {
        if (!self::canWrite($kind, $id)) {
            return ['ok' => false, 'reason' => 'not-writable'];
        }
        $onPost = \in_array($kind, self::POST_KINDS, true);
        if ($onPost ? !get_post($id) instanceof \WP_Post : !get_term($id) instanceof \WP_Term) {
            return ['ok' => false, 'reason' => 'no-row'];
        }
        if (self::of($kind, $id) === $robots) {
            return ['ok' => true, 'reason' => ''];
        }

        match (true) {
            $robots === '' && $onPost => delete_post_meta($id, self::META_KEY),
            $robots === ''            => delete_term_meta($id, self::META_KEY),
            $onPost                   => update_post_meta($id, self::META_KEY, $robots),
            default                   => update_term_meta($id, self::META_KEY, $robots),
        };

        return self::of($kind, $id) === $robots ? ['ok' => true, 'reason' => ''] : ['ok' => false, 'reason' => 'write'];
    }
}
