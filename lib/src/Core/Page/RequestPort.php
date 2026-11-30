<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

interface RequestPort
{
    public function pageFacts(): PageFacts;

    public function currentId(): int;

    public function isHomepage(): bool;

    public function currentUrl(): string;

    public function configuredSiteUrl(): string;

    public function activeLanguage(): string;

    public function siteDefaultLanguage(): string;

    public function categoryNameFor(int $entityId): string;
}
