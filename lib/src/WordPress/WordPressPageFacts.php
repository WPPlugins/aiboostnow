<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Page\PageFacts;
use AiBoost\V1\Core\Page\PageType;

defined('ABSPATH') or die;

final class WordPressPageFacts
{
    public static function ofTheQuery(?WordPressArchivePage $archivePage = null): PageFacts
    {
        $queried = get_queried_object();

        if (is_front_page()) {
            return new PageFacts(PageType::HOMEPAGE, 'site');
        }

        if (is_singular()) {
            if (is_attachment() || !$queried instanceof \WP_Post) {
                return new PageFacts(PageType::OTHER);
            }

            return new PageFacts(PageType::ARTICLE, 'article', (int) $queried->ID, behindPassword: $queried->post_password !== '');
        }

        if ((is_category() || is_tag() || is_tax()) && $queried instanceof \WP_Term) {
            return is_taxonomy_hierarchical($queried->taxonomy)
                ? new PageFacts(PageType::CATEGORY, 'category', (int) $queried->term_id, listsOtherItems: true)
                : new PageFacts(PageType::TAG, 'tag', (int) $queried->term_id, listsOtherItems: true);
        }

        if (is_search()) {
            return new PageFacts(PageType::SEARCH, listsOtherItems: true);
        }

        if (is_author()) {
            return new PageFacts(PageType::OTHER, listsOtherItems: true, archive: PageFacts::ARCHIVE_AUTHOR);
        }

        if (is_date()) {
            return new PageFacts(PageType::OTHER, listsOtherItems: true, archive: PageFacts::ARCHIVE_DATE);
        }

        if (is_home() || is_post_type_archive()) {
            $own = self::pageOfTheList($queried, $archivePage);

            return $own === null
                ? new PageFacts(PageType::OTHER, listsOtherItems: true)
                : new PageFacts(PageType::OTHER, 'article', (int) $own->ID, listsOtherItems: true);
        }

        return new PageFacts(is_404() ? PageType::UNKNOWN : PageType::OTHER);
    }

    public static function pageOfTheList(mixed $queried, ?WordPressArchivePage $archivePage): ?\WP_Post
    {
        if (is_front_page()) {
            return null;
        }
        if (is_home()) {
            return $queried instanceof \WP_Post ? $queried : null;
        }

        return is_post_type_archive() ? $archivePage?->ofTheQuery() : null;
    }
}
