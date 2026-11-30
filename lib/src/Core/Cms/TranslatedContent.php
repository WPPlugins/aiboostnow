<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

use AiBoost\V1\Core\Text\TranslationOverlayPort;

defined('ABSPATH') or die;

final class TranslatedContent implements ContentPort
{
    public function __construct(
        private readonly ContentPort $content,
        private readonly TranslationOverlayPort $overlay,
        private readonly string $language
    ) {
    }

    public function articleFacts(int $articleId): ?ArticleFacts
    {
        $facts = $this->content->articleFacts($articleId);
        if ($facts === null) {
            return null;
        }

        return new ArticleFacts(
            id:            $facts->id,
            title:         $this->row($facts->id, 'title', $facts->title),
            description:   $this->row($facts->id, 'meta_description', $facts->description),
            imageUrl:      $facts->imageUrl,
            publishedAt:   $facts->publishedAt,
            modifiedAt:    $facts->modifiedAt,
            authorName:    $this->row($facts->id, 'author_name', $facts->authorName),
            categoryName:  $this->row($facts->id, 'category_name', $facts->categoryName),
            language:      $facts->language,
            createdAt:     $facts->createdAt,
            hits:          $facts->hits,
            isBlogPosting: $facts->isBlogPosting,
        );
    }

    public function breadcrumbTrail(): array
    {
        return $this->content->breadcrumbTrail();
    }

    public function homeUrl(): string
    {
        return $this->content->homeUrl();
    }

    private function row(int $articleId, string $field, string $stored): string
    {
        if ($articleId <= 0) {
            return $stored;
        }

        return $this->overlay->overlay('article', $articleId, $field, $this->language) ?? $stored;
    }
}
