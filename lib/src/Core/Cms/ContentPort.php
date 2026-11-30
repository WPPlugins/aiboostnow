<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

interface ContentPort
{
    public function articleFacts(int $articleId): ?ArticleFacts;

    /**
     * @return list<BreadcrumbStep>
     */
    public function breadcrumbTrail(): array;

    public function homeUrl(): string;
}
