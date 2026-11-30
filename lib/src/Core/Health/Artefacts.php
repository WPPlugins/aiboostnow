<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

final class Artefacts
{
    public const PAGE = 'page';

    public const PAGE_SEO = 'page-seo';

    public const ROBOTS = 'robots';

    public const SITEMAP = 'sitemap';

    public const NEWS_FILE = 'news-file';

    public const LLMS = 'llms';

    public const SOCIAL_TAGS = 'social-tags';

    public const SHARE_IMAGE = 'share-image';

    public const ARTICLE = 'article';

    public const UPDATE_FEED = 'update-feed';

    public const SAMPLE_PREFIX = 'sample:';

    public const SITEMAP_CHILD_PREFIX = 'sitemap-child:';

    /** @param array<string,Artefact> $items */
    private function __construct(private readonly array $items)
    {
    }

    /** @param array<string,Artefact> $items */
    public static function of(array $items): self
    {
        return new self($items);
    }

    public static function none(): self
    {
        return new self([]);
    }

    public function get(string $name): Artefact
    {
        return $this->items[$name] ?? Artefact::notLookedAt();
    }

    /** @phpstan-return list<Artefact> the pages the run read, the home page first */
    public function pagesRead(): array
    {
        return array_values(array_filter(
            [$this->get(self::PAGE), $this->get(self::ARTICLE)],
            static fn (Artefact $page): bool => $page->isSeen()
        ));
    }

    /**
     * @return list<Artefact>
     */
    public function samples(): array
    {
        $out = [];
        foreach ($this->items as $name => $artefact) {
            if (str_starts_with($name, self::SAMPLE_PREFIX)) {
                $out[] = $artefact;
            }
        }

        return $out;
    }
}
