<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapChoice
{
    public const DEFAULT = 'default';

    public const IN = 'in';

    public const OUT = 'out';

    public const STATES = [self::DEFAULT, self::IN, self::OUT];

    public static function isState(string $state): bool
    {
        return \in_array($state, self::STATES, true);
    }
}
