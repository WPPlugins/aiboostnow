<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Page\LinkedPage;
use AiBoost\V1\Core\Page\PageGroup;
use AiBoost\V1\Core\Page\PageGroupsPort;
use AiBoost\V1\Core\Page\PageType;

defined('ABSPATH') or die;

final class WordPressPageGroups implements PageGroupsPort
{
    public const SERVED_BY = 'WordPress';

    public function pageOf(string $link): LinkedPage
    {
        $query = (string) wp_parse_url($link, PHP_URL_QUERY);
        $parts = [];
        parse_str($query !== '' ? $query : ltrim($link, '?'), $parts);

        [$type, $group] = match (true) {
            isset($parts['s'])                                                    => [PageType::SEARCH, PageGroup::OTHER],
            isset($parts['tag'])                                                  => [PageType::TAG, PageGroup::CONTENT],
            isset($parts['cat']) || isset($parts['category_name'])               => [PageType::CATEGORY, PageGroup::CONTENT],
            isset($parts['p']) || isset($parts['page_id']) || isset($parts['name']) || isset($parts['pagename']) => [PageType::ARTICLE, PageGroup::CONTENT],
            default                                                               => [PageType::OTHER, PageGroup::OTHER],
        };

        return new LinkedPage($type, $group, self::SERVED_BY);
    }

    public function offers(PageType $type): bool
    {
        return $type === PageType::SEARCH || ($type === PageType::TAG && taxonomy_exists('post_tag'));
    }
}
