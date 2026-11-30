<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapEntry
{
    /**
     * @param list<SitemapImage>     $images
     * @param list<SitemapAlternate> $alternates
     */
    public function __construct(
        public readonly string $loc,
        public readonly string $lastmod,
        public readonly string $kind,
        public readonly int $id,
        public readonly array $images = [],
        public readonly array $alternates = [],
        public readonly string $title = '',
        public readonly string $identityKind = '',
        public readonly string $description = '',
        public readonly string $language = '',
        public readonly int $identityId = 0,
        public readonly string $versionOf = ''
    ) {
    }

    /** @phpstan-return array{0:string,1:int} the content this address shows, else the entry itself */
    public function contentIdentity(): array
    {
        return [
            $this->identityKind !== '' ? $this->identityKind : $this->kind,
            $this->identityId > 0 ? $this->identityId : $this->id,
        ];
    }

    /**
     * @param list<SitemapAlternate> $alternates
     */
    public function withAlternates(array $alternates): self
    {
        $kept = [];
        foreach ($alternates as $alternate) {
            if ($alternate instanceof SitemapAlternate) {
                $kept[] = $alternate;
            }
        }

        if ($kept === []) {
            return $this;
        }

        return new self(
            loc:        $this->loc,
            lastmod:    $this->lastmod,
            kind:       $this->kind,
            id:         $this->id,
            images:     $this->images,
            alternates: [...$this->alternates, ...$kept],
            title:      $this->title,
            identityKind: $this->identityKind,
            description: $this->description,
            language:    $this->language,
            identityId:  $this->identityId,
            versionOf:   $this->versionOf,
        );
    }
}
