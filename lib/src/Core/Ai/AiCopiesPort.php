<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Extensions\AnswersAnAddress;
use AiBoost\V1\Core\Extensions\ClaimedAddress;
use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Sitemap\SitemapEntry;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

#[ExtensionSlot('ai_copies', ExtensionSlots::APPEND)]
interface AiCopiesPort extends AnswersAnAddress
{
    /**
     * @phpstan-param list<SitemapEntry> $published
     * @phpstan-param LlmsContent $site the site's name and address, with no entries
     * @phpstan-return string|null
     */
    public function document(ClaimedAddress $address, array $published, LlmsContent $site, LlmsTxt $guide): ?string;

    /** @phpstan-return string */
    public function guideUrl(SitemapEntry $entry): string;

    /**
     * @phpstan-param float|null $seconds
     * @phpstan-return int
     */
    public function fillCopies(?float $seconds): int;

    /**
     * @phpstan-param string $pageUrl the address of the page a claimed copy names
     * @phpstan-param \Closure(PageContext):string $canonicalOf the canonical a page writes
     */
    public function copyFor(
        string $pageUrl,
        PageContext $routed,
        ?Sitemap $list,
        \Closure $canonicalOf,
        TextProviderPort $text,
        ?MarkdownSelectors $selectors
    ): ?ServedCopy;

    public function discoveryLink(PageContext $page, ?Sitemap $list): ?DataValue;

    /**
     * @phpstan-param  list<SitemapEntry> $published
     * @phpstan-return list<string>
     */
    public function copyAddresses(array $published): array;

    /** @phpstan-param list<SitemapEntry> $published */
    public function articleWithCopy(array $published): string;
}
