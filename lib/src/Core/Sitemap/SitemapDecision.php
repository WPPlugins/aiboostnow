<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapDecision
{
    public const OUT_SITEMAP_OFF = 'sitemap-off';

    public const IN_HOMEPAGE = 'homepage';

    public const IN_TYPE_ON = 'type-on';

    public const IN_INCLUDED = 'included';

    public const OUT_TYPE_OFF = 'type-off';

    public const OUT_EXCLUDED = 'excluded';

    public const OUT_CONTAINER_EXCLUDED = 'container-excluded';

    public const OUT_SYSTEM = 'system';

    public const OUT_NOINDEX_TYPE = 'noindex-type';

    public const OUT_NOINDEX_OWN = 'noindex-own';

    public const OUT_NOINDEX_MENU = 'noindex-menu';

    public const OUT_UNUSABLE = 'unusable';

    public const OUT_DUPLICATE = 'duplicate';

    public const OUT_CAP = 'cap';

    /**
     * @param string $reason one of the constants above, or the reason of the {@see SitemapExclusionsPort} that leaves it out
     * @param string $detail the settings key behind it, or '' when there is none
     * @param string $choice the owner's OWN entry on this row — a {@see SitemapChoice}
     * @param bool   $handSet does this row carry its own entry at all?
     * @param bool   $autoIncluded what the rules ALONE would say about this row —
     */
    public function __construct(
        public readonly SitemapItem $item,
        public readonly bool $included,
        public readonly string $reason,
        public readonly string $detail = '',
        public readonly string $choice = '',
        public readonly bool $handSet = false,
        public readonly bool $autoIncluded = false
    ) {
    }
}
