<?php

/**
 * @package     AiBoost\V1\Core\Host
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Host;

defined('ABSPATH') or die;

enum HostTrait: string
{
    case AuthorArchives = 'author-archives';

    case DateArchives = 'date-archives';

    case PostTypes = 'post-types';

    case LanguagePluginHeadLinks = 'language-plugin-head-links';

    /** @phpstan-param list<HostTrait> $traits */
    public static function signature(array $traits): string
    {
        $values = array_map(static fn (HostTrait $trait): string => $trait->value, $traits);
        sort($values);

        return implode(' ', $values);
    }
}
