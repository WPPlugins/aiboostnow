<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapItem
{
    public const KIND_HOMEPAGE = 'homepage';
    public const KIND_ARTICLE  = 'article';
    public const KIND_CATEGORY = 'category';
    public const KIND_MENU     = 'menu';
    public const KIND_TAG      = 'tag';

    /** @var list<string> Every kind an item may be. */
    public const KINDS = [
        self::KIND_HOMEPAGE,
        self::KIND_ARTICLE,
        self::KIND_CATEGORY,
        self::KIND_MENU,
        self::KIND_TAG,
    ];

    /**
     * @param string             $kind      one of self::KINDS
     * @param int                $id        the row's own id (0 for the homepage)
     * @param string             $loc       the address the ROUTER produced — unchecked here
     * @param string             $lastmod   'YYYY-MM-DDTHH:MM:SS+00:00', 'YYYY-MM-DD' or ''
     * @param string             $title     for the news feed and image titles
     * @param list<SitemapImage> $images
     * @param string             $opensKind what this item's page actually IS ('' = itself)
     * @param int                $opensId   the id of the content it opens (0 = none)
     * @param string             $published 'YYYY-MM-DDTHH:MM:SS+00:00' or '' — news only
     * @param string             $language  the row's own language tag, '*' or ''
     * @param bool               $neverPublic the host says this page is never one for search engines (a login form, a search form)
     * @param bool               $searchPage  the host says this page shows search results
     * @param list<int>          $containerIds the CATEGORY chain this page lives in, nearest first
     */
    public function __construct(
        public readonly string $kind,
        public readonly int $id,
        public readonly string $loc,
        public readonly string $lastmod = '',
        public readonly string $title = '',
        public readonly array $images = [],
        public readonly string $opensKind = '',
        public readonly int $opensId = 0,
        public readonly string $published = '',
        public readonly string $language = '',
        public readonly bool $neverPublic = false,
        public readonly bool $searchPage = false,
        public readonly array $containerIds = [],
        public readonly string $description = '',
        public readonly string $servedIn = '',
        public readonly bool $needsServedAddress = false,
        public readonly string $robots = '',
        public readonly bool $robotsFromMenuPage = false
    ) {
    }

    public function servedLanguage(): string
    {
        return $this->servedIn !== '' ? $this->servedIn : $this->language;
    }

    public function withLoc(string $loc): self
    {
        if ($loc === '' || $loc === $this->loc) {
            return $this;
        }

        return $this->rebuilt($loc, $this->needsServedAddress);
    }

    public function needingServedAddress(): self
    {
        return $this->needsServedAddress ? $this : $this->rebuilt($this->loc, true);
    }

    public function withMenuPageRobots(string $robots): self
    {
        return $robots === '' || $robots === $this->robots ? $this : $this->rebuilt($this->loc, $this->needsServedAddress, $robots, true);
    }

    private function rebuilt(string $loc, bool $needsServedAddress, ?string $robots = null, ?bool $robotsFromMenuPage = null): self
    {
        return new self(
            kind:         $this->kind,
            id:           $this->id,
            loc:          $loc,
            lastmod:      $this->lastmod,
            title:        $this->title,
            images:       $this->images,
            opensKind:    $this->opensKind,
            opensId:      $this->opensId,
            published:    $this->published,
            language:     $this->language,
            neverPublic:  $this->neverPublic,
            searchPage:   $this->searchPage,
            containerIds: $this->containerIds,
            description:  $this->description,
            servedIn:     $this->servedIn,
            needsServedAddress: $needsServedAddress,
            robots:       $robots ?? $this->robots,
            robotsFromMenuPage: $robotsFromMenuPage ?? $this->robotsFromMenuPage,
        );
    }

    /**
     * @return array{0:string,1:int}
     */
    public function contentIdentity(): array
    {
        if ($this->opensKind !== '' && $this->opensId > 0) {
            return [$this->opensKind, $this->opensId];
        }

        return [$this->kind, $this->id];
    }
}
