<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

enum PageType: string
{
    case HOMEPAGE        = 'homepage';
    case ARTICLE         = 'article';
    case CATEGORY        = 'category';
    case FEATURED        = 'featured';
    case CONTACT         = 'contact';
    case TAG             = 'tag';
    case SEARCH          = 'search';
    case MENU_OTHER      = 'menu_other';
    case OTHER           = 'other';
    case UNKNOWN         = 'unknown';
}
