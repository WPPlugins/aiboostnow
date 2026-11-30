<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Extensions\AnswersAnAddress;
use AiBoost\V1\Core\Extensions\ClaimedAddress;
use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Text\OwnerTextLanguagesPort;

defined('ABSPATH') or die;

#[ExtensionSlot('news_sitemap', ExtensionSlots::APPEND)]
interface NewsSitemapPort extends AnswersAnAddress
{
    /**
     * @phpstan-param \Closure(list<SitemapItem>,bool):array{0:list<SitemapItem>,1:list<SitemapEntry>} $served the items as the sitemap serves its own, and the entries its plan makes of them
     * @phpstan-param list<OwnerTextLanguagesPort> $ownerTexts
     */
    public function document(ClaimedAddress $address, \Closure $served, array $ownerTexts): ?string;

    /**
     * @phpstan-param \Closure(list<SitemapItem>,bool):array{0:list<SitemapItem>,1:list<SitemapEntry>} $served
     * @phpstan-return array{loc:string,lastmod:string}|null
     */
    public function indexChild(string $base, \Closure $served): ?array;

    public function keepsTheSitemapAnIndex(): bool;
}
