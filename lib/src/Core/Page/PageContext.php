<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

final class PageContext
{
    public function __construct(
        public readonly PageType $type,
        public readonly string $entityKind,
        public readonly int $entityId,
        public readonly int $rawId,
        public readonly bool $isHomepage,
        public readonly string $language,
        public readonly string $siteDefaultLanguage,
        public readonly string $canonical,
        public readonly bool $indexable,
        public readonly string $noindexReason,
        private readonly bool $listsItems = false,
        public readonly bool $listsCategories = false,
    ) {
    }

    public function withCanonical(string $canonical): self
    {
        return new self(
            type:                $this->type,
            entityKind:          $this->entityKind,
            entityId:            $this->entityId,
            rawId:               $this->rawId,
            isHomepage:          $this->isHomepage,
            language:            $this->language,
            siteDefaultLanguage: $this->siteDefaultLanguage,
            canonical:           $canonical,
            indexable:           $this->indexable,
            noindexReason:       $this->noindexReason,
            listsItems:          $this->listsItems,
            listsCategories:     $this->listsCategories,
        );
    }

    public function withIndexable(bool $indexable, string $noindexReason = ''): self
    {
        return new self(
            type:                $this->type,
            entityKind:          $this->entityKind,
            entityId:            $this->entityId,
            rawId:               $this->rawId,
            isHomepage:          $this->isHomepage,
            language:            $this->language,
            siteDefaultLanguage: $this->siteDefaultLanguage,
            canonical:           $this->canonical,
            indexable:           $indexable,
            noindexReason:       $indexable ? '' : $noindexReason,
            listsItems:          $this->listsItems,
            listsCategories:     $this->listsCategories,
        );
    }

    public function isArticle(): bool
    {
        return $this->type === PageType::ARTICLE && $this->entityId > 0;
    }

    public function isContact(): bool
    {
        return $this->type === PageType::CONTACT;
    }

    public function listsOtherItems(): bool
    {
        return $this->type === PageType::TAG || $this->type === PageType::SEARCH || $this->listsItems;
    }

    public function isContentEntity(): bool
    {
        return $this->entityId > 0 && $this->entityKind !== '' && $this->entityKind !== 'site';
    }
}
