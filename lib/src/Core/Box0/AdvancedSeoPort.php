<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

use AiBoost\V1\Core\Box2\LocaleAlternatesPort;
use AiBoost\V1\Core\Cms\ArticleFacts;
use AiBoost\V1\Core\Cms\EntityContentPort;
use AiBoost\V1\Core\Cms\EntityFacts;
use AiBoost\V1\Core\Cms\SocialContentPort;
use AiBoost\V1\Core\Cms\SocialOverrides;
use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Language\LanguageCodes;
use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Sitemap\SitemapDecision;
use AiBoost\V1\Core\Sitemap\SitemapEntry;
use AiBoost\V1\Core\Sitemap\SitemapImage;
use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;

defined('ABSPATH') or die;

#[ExtensionSlot('advanced_seo', ExtensionSlots::APPEND)]
interface AdvancedSeoPort
{
    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return string
     */
    public function canonicalOf(array $settings, string $url): string;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return array{0:string,1:string}|null
     */
    public function sitemapReason(array $settings, string $url, ?IndexabilityPolicy $paths): ?array;

    /** @phpstan-param list<SitemapDecision> $decisions */
    public function sitemapDrops(array $decisions): int;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return list<string>
     */
    public function robotsDirectives(array $settings, string $pageType): array;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<SitemapImage> $images
     * @phpstan-return list<SitemapImage>
     */
    public function sitemapImages(array $settings, array $images): array;

    /**
     * @phpstan-param list<SitemapEntry> $entries
     * @phpstan-return string
     */
    public function urlsetNamespaces(array $entries): string;

    /** @phpstan-return string */
    public function entryLines(SitemapEntry $entry): string;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return string
     */
    public function ogType(array $settings, ?ArticleFacts $article, ?SocialOverrides $overrides): string;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return ?SocialOverrides
     */
    public function articleOverrides(array $settings, int $articleId, SocialContentPort $content): ?SocialOverrides;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return ?EntityFacts
     */
    public function entityOverrides(array $settings, string $kind, int $id, EntityContentPort $entities): ?EntityFacts;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<LocaleAlternatesPort> $alternates
     * @phpstan-return list<array{0:string,1:DataValue}>
     */
    public function localeTags(array $settings, PageContext $page, array $alternates, LanguageCodes $codes): array;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param \Closure(string,int,string,string):string $localised
     * @phpstan-return list<array{0:string,1:ContentValue|DataValue}>
     */
    public function articleTags(array $settings, string $ogType, ArticleFacts $article, SocialContentPort $content, \Closure $localised): array;

    /** @phpstan-return list<string> */
    public function noindexPathKeys(): array;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param string       $basePath
     * @phpstan-param list<string> $sefPrefixes
     * @phpstan-param string       $servedBare
     * @phpstan-return string
     */
    public function noindexedBy(array $settings, string $path, string $basePath, array $sefPrefixes, string $servedBare): string;
}
