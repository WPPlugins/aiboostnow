<?php

/**
 * @package     AiBoost\V1\Core\Inventory
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Inventory;

defined('ABSPATH') or die;

final class AddressRow
{
    public const INDEX_DEFAULT = 'default';

    public const INDEX_PATH_LIST = 'noindex-path';

    public const INDEX_TYPE_OFF = 'noindex-type';

    public const INDEX_HAND_SET = 'hand-set';

    public const INDEX_SITE_DEFAULT = 'site-noindex';

    /**
     * @param string $kind         one of {@see \AiBoost\V1\Core\Sitemap\SitemapItem}::KINDS
     * @param int    $id           the row's own id (0 for the homepage)
     * @param string $url          the address the router produced
     * @param string $title        what the owner calls it
     * @param bool   $inSitemap    the effective value
     * @param string $sitemapReason a {@see \AiBoost\V1\Core\Sitemap\SitemapDecision} code
     * @param string $sitemapKey   the settings key behind that verdict, or ''
     * @param bool   $indexed      the effective value
     * @param string $indexReason  one of the INDEX_* codes above, or SitemapDecision's noindex-own / noindex-menu
     * @param string $indexKey     the settings key behind that verdict, or ''
     * @param string $indexChoice  the DIRECT entry — a {@see \AiBoost\V1\Core\Page\RobotsChoice} state
     * @param bool   $indexHandSet does a direct entry exist at all?
     * @param bool   $indexWritable can this row's answer be stored anywhere?
     * @param string $sitemapChoice the DIRECT sitemap entry — a {@see \AiBoost\V1\Core\Sitemap\SitemapChoice} state
     * @param bool   $sitemapHandSet does a direct sitemap entry exist on this row?
     * @param bool   $sitemapWritable can this row's sitemap answer be stored anywhere?
     * @param bool   $sitemapAuto  what the rules ALONE would say; $indexAuto is its index-axis twin
     */
    public function __construct(
        public readonly string $kind,
        public readonly int $id,
        public readonly string $url,
        public readonly string $title,
        public readonly bool $inSitemap,
        public readonly string $sitemapReason,
        public readonly string $sitemapKey,
        public readonly bool $indexed,
        public readonly string $indexReason,
        public readonly string $indexKey,
        public readonly string $indexChoice = 'default',
        public readonly bool $indexHandSet = false,
        public readonly bool $indexWritable = false,
        public readonly string $sitemapChoice = 'default',
        public readonly bool $sitemapHandSet = false,
        public readonly bool $sitemapWritable = false,
        public readonly bool $sitemapAuto = false,
        public readonly bool $indexAuto = true
    ) {
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'kind'          => $this->kind,
            'id'            => $this->id,
            'url'           => $this->url,
            'title'         => $this->title,
            'inSitemap'     => $this->inSitemap,
            'sitemapReason' => $this->sitemapReason,
            'sitemapKey'    => $this->sitemapKey,
            'indexed'       => $this->indexed,
            'indexReason'   => $this->indexReason,
            'indexKey'      => $this->indexKey,
            'indexChoice'   => $this->indexChoice,
            'indexHandSet'  => $this->indexHandSet,
            'indexWritable' => $this->indexWritable,
            'sitemapChoice'   => $this->sitemapChoice,
            'sitemapHandSet'  => $this->sitemapHandSet,
            'sitemapWritable' => $this->sitemapWritable,
            'sitemapAuto'     => $this->sitemapAuto,
            'indexAuto'       => $this->indexAuto,
        ];
    }
}
