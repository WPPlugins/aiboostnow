<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\UrlCheck\MenuItemPathsPort;

defined('ABSPATH') or die;

final class WordPressMenuItemPaths implements MenuItemPathsPort
{
    public function published(): array
    {
        return [];
    }

    public function tagsBySef(array $sefCodes): array
    {
        return [];
    }

    public function tagServedBare(): string
    {
        return '';
    }
}
