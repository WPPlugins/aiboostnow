<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Host\AddressWords;
use AiBoost\V1\Core\Host\HostFacts;
use AiBoost\V1\Core\Host\HostTrait;
use AiBoost\V1\Core\Host\SigningNames;
use AiBoost\V1\Core\Http\SelfFetch;

defined('ABSPATH') or die;

final class WordPressHostFacts
{
    public const PRODUCT_NAME = 'AI Boost for WordPress';

    public const FREE_NAME = 'AI Boost for WordPress FREE';

    public const FREE_MAIN_FILE = 'aiboost.php';

    public const CMS_NAME = 'WordPress';

    /** @var list<string> */
    public const ROUTING_VARIABLES = ['p', 'page_id', 'name', 'pagename', 'post_type', 'cat', 'category_name', 'tag', 'taxonomy', 'term', 'author', 'author_name', 'attachment_id'];

    /** @var list<string> */
    public const UNROUTED_ADDRESS_VARIABLES = ['p', 'page_id', 'cat', 'tag', 'author', 'attachment_id', 'post_type'];

    /** @var array<string,int> */
    public const PAGING_VARIABLES_TO_THEIR_FIRST_PAGE = ['paged' => 1, 'page' => 1, 'cpage' => 1];

    /** @var list<string> */
    public const CONTENT_SELECTING_VARIABLES = ['m', 'year', 'monthnum', 'day', 'w', 's'];

    public const SEARCH_QUERY_VARIABLE = 's';

    /** @var list<string> */
    public const SEARCH_FILTER_VARIABLES = [];

    /** @var list<string> */
    public const VIEW_ONLY_VARIABLES = ['preview', 'replytocom', 'embed'];

    /** @var list<HostTrait> */
    public const TRAITS = [HostTrait::AuthorArchives, HostTrait::DateArchives, HostTrait::PostTypes, HostTrait::LanguagePluginHeadLinks];

    public static function say(string $pluginFolder): void
    {
        $free = is_file(rtrim($pluginFolder, '/\\') . '/' . self::FREE_MAIN_FILE);

        HostFacts::say(
            self::PRODUCT_NAME,
            self::CMS_NAME,
            new AddressWords(
                routingVariables:                self::ROUTING_VARIABLES,
                unroutedAddressVariables:        self::UNROUTED_ADDRESS_VARIABLES,
                pagingVariablesToTheirFirstPage: self::PAGING_VARIABLES_TO_THEIR_FIRST_PAGE,
                contentSelectingVariables:       self::CONTENT_SELECTING_VARIABLES,
                searchQueryVariable:             self::SEARCH_QUERY_VARIABLE,
                searchFilterVariables:           self::SEARCH_FILTER_VARIABLES,
                viewOnlyVariables:               self::VIEW_ONLY_VARIABLES,
            ),
            WordPressOtherWriters::said(),
            self::TRAITS,
            $free ? new SigningNames(self::FREE_NAME, [self::PRODUCT_NAME]) : new SigningNames(self::PRODUCT_NAME, [self::FREE_NAME]),
        );
        SelfFetch::sendThrough(new WordPressHttpWire());
    }
}
