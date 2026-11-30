<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Extensions\ClaimedAddress;
use AiBoost\V1\Core\Extensions\ClaimedAddresses;
use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Sitemap\SitemapEntry;
use AiBoost\V1\Core\Sitemap\SitemapItem;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class AiFiles
{
    public const TYPE_TEXT = 'text/plain; charset=utf-8';

    private ?Sitemap $list = null;

    /**
     * @phpstan-param list<AiCopiesPort>              $copies
     * @phpstan-param list<LlmsBusinessSectionsPort> $businessSections
     */
    public function __construct(
        private readonly AiSettings $settings,
        private readonly ?Sitemap $sitemap,
        private readonly OwnerTextPort $owner,
        private readonly TextProviderPort $text,
        private readonly string $siteName = '',
        private readonly string $baseUrl = '',
        private readonly array $copies = [],
        private readonly ?MarkdownSelectors $selectors = null,
        private readonly array $businessSections = []
    ) {
    }

    /**
     * @return array{body:string,type:string}|null
     */
    public function document(AiRequest $request): ?array
    {
        $body = match ($request->kind) {
            AiRequest::LLMS     => $this->llms()->shortFile($this->contentOf($this->listedEntries())),
            AiRequest::ASKED    => $this->answered($request->file),
            AiRequest::KEY_FILE => $this->keyFile(),
            default             => null,
        };

        return $body === null || $body === '' ? null : ['body' => $body, 'type' => self::TYPE_TEXT];
    }

    /** @phpstan-param float|null $seconds */
    public function fillPageCopies(?float $seconds = null): int
    {
        $stored = 0;
        foreach ($this->copies as $port) {
            $stored += $port->fillCopies($seconds);
        }

        return $stored;
    }

    public function copyAsked(AiRequest $request): ?ClaimedAddress
    {
        if ($request->kind !== AiRequest::ASKED) {
            return null;
        }
        foreach (ClaimedAddresses::of($this->copies, $request->file) as [, $address]) {
            if ($address->isPageCopy()) {
                return $address;
            }
        }

        return null;
    }

    public function copyFor(ClaimedAddress $asked, PageContext $routed): ?ServedCopy
    {
        $pageUrl = $this->baseUrl . '/' . ltrim((string) $asked->page, '/');
        foreach ($this->copies as $port) {
            $copy = $port->copyFor($pageUrl, $routed, $this->aiList(), $this->settings->canonicalWrittenFor(...), $this->text, $this->selectors);
            if ($copy !== null) {
                return $copy;
            }
        }

        return null;
    }

    public function indexNowAutoSubmits(): bool
    {
        return $this->settings->indexNowAutoSubmits();
    }

    public function indexNowKey(): string
    {
        return $this->settings->servedIndexNowKey();
    }

    public function discoveryLink(PageContext $page): ?DataValue
    {
        foreach ($this->copies as $port) {
            $link = $port->discoveryLink($page, $this->aiList());
            if ($link !== null) {
                return $link;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function markdownUrls(): array
    {
        $out = [];
        foreach ($this->copies as $port) {
            foreach ($port->copyAddresses($this->publishedEntries()) as $url) {
                if (!\in_array($url, $out, true)) {
                    $out[] = $url;
                }
            }
        }

        return $out;
    }

    public function articleWithCopy(): string
    {
        foreach ($this->copies as $port) {
            $article = $port->articleWithCopy($this->publishedEntries());
            if ($article !== '') {
                return $article;
            }
        }

        return '';
    }

    public function pageUrls(): array
    {
        $out = [];
        foreach ($this->publishedEntries() as $entry) {
            $out[] = $entry->loc;
        }

        return $out;
    }

    /** @phpstan-return list<string> */
    public function indexNowAddressesOf(int $articleId): array
    {
        if ($this->sitemap === null || $articleId <= 0) {
            return [];
        }

        $out = [];
        foreach ($this->sitemap->pageEntries(SitemapItem::KIND_ARTICLE, $articleId) as $entry) {
            if ($entry->kind === SitemapItem::KIND_HOMEPAGE || $entry->contentIdentity() !== [SitemapItem::KIND_ARTICLE, $articleId]) {
                continue;
            }
            if ($entry->loc !== '' && !\in_array($entry->loc, $out, true)) {
                $out[] = $entry->loc;
            }
        }

        return $out;
    }

    /**
     * @param  list<string> $urls
     * @return array{host:string,key:string,keyLocation:string,urlList:list<string>}|null
     */
    public function indexNowPayload(array $urls): ?array
    {
        if (!$this->settings->indexNowIsEnabled()) {
            return null;
        }

        $kept = $urls;

        return IndexNow::payload($this->baseUrl, $this->settings->indexNowKey(), $kept);
    }

    private function llms(): LlmsTxt
    {
        return new LlmsTxt($this->settings, $this->owner, $this->text, $this->businessSections);
    }

    private function answered(string $file): ?string
    {
        foreach (ClaimedAddresses::of($this->copies, $file) as [$port, $address]) {
            if ($address->isPageCopy()) {
                continue;
            }
            $document = $port->document($address, $this->publishedEntries(), $this->contentOf([]), $this->llms());
            if ($document !== null) {
                return $document;
            }
        }

        return null;
    }

    private function keyFile(): ?string
    {
        if (!$this->settings->indexNowIsEnabled()) {
            return null;
        }

        return $this->settings->indexNowKey() . "\n";
    }

    private function aiList(): ?Sitemap
    {
        if ($this->sitemap === null || $this->settings->followsSitemap()) {
            return $this->sitemap;
        }

        return $this->list ??= $this->sitemap->withEveryTypeOn();
    }

    /** @return list<SitemapEntry> */
    private function publishedEntries(): array
    {
        return $this->aiList()?->planResult()->entries ?? [];
    }

    private function guideUrl(SitemapEntry $entry): string
    {
        foreach ($this->copies as $port) {
            $url = $port->guideUrl($entry);
            if ($url !== '') {
                return $url;
            }
        }

        return $entry->loc;
    }

    /** @phpstan-return list<SitemapEntry> */
    private function listedEntries(): array
    {
        return $this->aiList()?->planWithNewestArticles($this->settings->recentArticleCount())->entries ?? [];
    }

    /** @phpstan-param list<SitemapEntry> $entries */
    private function contentOf(array $entries): LlmsContent
    {
        $pages  = [];
        $recent = [];

        foreach ($entries as $entry) {
            $title = $entry->title;
            if ($title === '' && $entry->kind === SitemapItem::KIND_HOMEPAGE) {
                $title = $this->siteName;
            }

            $listed = new LlmsEntry(
                title: $title,
                url:   $this->guideUrl($entry),
                note:  $entry->description,
                kind:  $entry->kind,
                item:  $entry->kind . '#' . $entry->id,
            );

            if ($entry->kind === SitemapItem::KIND_MENU || $entry->kind === SitemapItem::KIND_HOMEPAGE) {
                $pages[] = $listed;
            }
            if ($entry->kind === SitemapItem::KIND_ARTICLE) {
                $recent[] = [$entry->lastmod, $listed];
            }
        }

        usort($recent, static fn (array $a, array $b): int => strcmp((string) $b[0], (string) $a[0]));

        return new LlmsContent(
            siteName: $this->siteName,
            baseUrl:  rtrim($this->baseUrl, '/'),
            pages:    $pages,
            recent:   array_map(static fn (array $row): LlmsEntry => $row[1], $recent),
        );
    }
}
