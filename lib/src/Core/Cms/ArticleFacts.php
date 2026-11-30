<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

final class ArticleFacts
{
    public function __construct(
        public readonly int $id,
        public readonly string $title = '',
        public readonly string $description = '',
        public readonly string $imageUrl = '',
        public readonly string $publishedAt = '',
        public readonly string $modifiedAt = '',
        public readonly string $authorName = '',
        public readonly string $categoryName = '',
        public readonly string $language = '',
        public readonly string $createdAt = '',
        public readonly int $hits = 0,
        public readonly bool $isBlogPosting = false,
    ) {
    }
}
