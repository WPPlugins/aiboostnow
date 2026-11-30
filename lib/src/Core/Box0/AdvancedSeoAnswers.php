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
use AiBoost\V1\Core\Language\LanguageCodes;
use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Sitemap\SitemapDecision;
use AiBoost\V1\Core\Sitemap\SitemapImage;
use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;

defined('ABSPATH') or die;

final class AdvancedSeoAnswers
{
    /**
     * @phpstan-param list<AdvancedSeoPort> $ports
     * @phpstan-param array<string,mixed> $settings
     */
    public function __construct(private readonly array $ports, private readonly array $settings)
    {
    }

    public function canonicalOf(string $url): string
    {
        foreach ($this->ports as $port) {
            $url = $port->canonicalOf($this->settings, $url);
        }

        return $url;
    }

    /** @phpstan-return array{0:string,1:string}|null */
    public function sitemapReason(string $url, ?IndexabilityPolicy $paths): ?array
    {
        foreach ($this->ports as $port) {
            $reason = $port->sitemapReason($this->settings, $url, $paths);
            if ($reason !== null) {
                return $reason;
            }
        }

        return null;
    }

    /** @phpstan-param list<SitemapDecision> $decisions */
    public function sitemapDrops(array $decisions): int
    {
        $drops = 0;
        foreach ($this->ports as $port) {
            $drops += $port->sitemapDrops($decisions);
        }

        return $drops;
    }

    /** @phpstan-return list<string> */
    public function robotsDirectives(string $pageType): array
    {
        $directives = [];
        foreach ($this->ports as $port) {
            array_push($directives, ...$port->robotsDirectives($this->settings, $pageType));
        }

        return $directives;
    }

    /**
     * @phpstan-param list<SitemapImage> $images
     * @phpstan-return list<SitemapImage>
     */
    public function sitemapImages(array $images): array
    {
        $kept = [];
        foreach ($this->ports as $port) {
            array_push($kept, ...$port->sitemapImages($this->settings, $images));
        }

        return $kept;
    }

    public function ogType(?ArticleFacts $article, ?SocialOverrides $overrides): string
    {
        foreach ($this->ports as $port) {
            $type = $port->ogType($this->settings, $article, $overrides);
            if ($type !== '') {
                return $type;
            }
        }

        return '';
    }

    public function articleOverrides(int $articleId, SocialContentPort $content): ?SocialOverrides
    {
        foreach ($this->ports as $port) {
            $overrides = $port->articleOverrides($this->settings, $articleId, $content);
            if ($overrides !== null) {
                return $overrides;
            }
        }

        return null;
    }

    public function entityOverrides(string $kind, int $id, EntityContentPort $entities): ?EntityFacts
    {
        foreach ($this->ports as $port) {
            $overrides = $port->entityOverrides($this->settings, $kind, $id, $entities);
            if ($overrides !== null) {
                return $overrides;
            }
        }

        return null;
    }

    /**
     * @phpstan-param list<LocaleAlternatesPort> $alternates
     * @phpstan-return list<array{0:string,1:DataValue}>
     */
    public function localeTags(PageContext $page, array $alternates, LanguageCodes $codes): array
    {
        $tags = [];
        foreach ($this->ports as $port) {
            array_push($tags, ...$port->localeTags($this->settings, $page, $alternates, $codes));
        }

        return $tags;
    }

    /**
     * @phpstan-param \Closure(string,int,string,string):string $localised
     * @phpstan-return list<array{0:string,1:ContentValue|DataValue}>
     */
    public function articleTags(string $ogType, ArticleFacts $article, SocialContentPort $content, \Closure $localised): array
    {
        $tags = [];
        foreach ($this->ports as $port) {
            array_push($tags, ...$port->articleTags($this->settings, $ogType, $article, $content, $localised));
        }

        return $tags;
    }
}
