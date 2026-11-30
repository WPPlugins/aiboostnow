<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Box0\AdvancedSeoAnswers;
use AiBoost\V1\Core\Box2\ImageReferenceCleaner;
use AiBoost\V1\Core\Cms\BreadcrumbStep;
use AiBoost\V1\Core\Cms\DocumentPort;
use AiBoost\V1\Core\Cms\ContentPort;
use AiBoost\V1\Core\Cms\LanguageHomePort;
use AiBoost\V1\Core\Cms\TranslatedContent;
use AiBoost\V1\Core\Language\LanguageCodes;
use AiBoost\V1\Core\Output\HeadBlock;
use AiBoost\V1\Core\Output\Section;
use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Page\SiteShapePort;
use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\NoTranslationOverlay;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\OwnerValue;
use AiBoost\V1\Core\Text\SiteName;
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\Core\Text\TextValue;
use AiBoost\V1\Core\Text\TranslationOverlayPort;

defined('ABSPATH') or die;

final class StructuredData
{
    public const SOURCE = 'core';

    public const EMITTED_KEYS = [BreadcrumbNode::KEY_HOME];

    public const KEY_SKIPPED = 'AIBOOST_V1_BOX1_SKIPPED';
    public const KEY_SKIPPED_UNRENDERABLE = 'AIBOOST_V1_BOX1_UNRENDERABLE';

    private const LT_ESCAPE = '\\' . 'u003C';

    private bool $applied = false;

    private bool $sealed = false;

    private ?bool $indexable = null;

    private ?PageContext $page = null;

    private ?NodeIds $ids = null;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<ExtraNodesPort> $extraNodes
     * @phpstan-param list<SiteTypesPort> $siteTypes
     * @phpstan-param list<\AiBoost\V1\Core\Box0\AdvancedSeoPort> $advancedSeo
     * @phpstan-param list<LocationsPort> $locations
     * @phpstan-param list<PageEntitiesPort> $pageEntities
     * @phpstan-param list<PageTrailPort> $pageTrails
     */
    public function __construct(
        private readonly array $settings,
        private readonly OwnerTextPort $owner,
        private readonly ContentPort $content,
        private readonly TranslationOverlayPort $translations = new NoTranslationOverlay(),
        private readonly array $schemaNodes = [],
        private readonly LanguageCodes $languageCodes = new LanguageCodes(),
        private readonly ?ContentLanguagePort $contentLanguage = null,
        private readonly ?LanguageHomePort $languageHomes = null,
        private readonly ?ImageReferenceCleaner $imageCleaner = null,
        private readonly array $extraNodes = [],
        private readonly array $siteTypes = [],
        private readonly array $advancedSeo = [],
        private readonly array $locations = [],
        private readonly ?SiteShapePort $siteShape = null,
        private readonly ?PageAboutPort $pageAbout = null,
        private readonly array $pageEntities = [],
        private readonly array $pageTrails = []
    ) {
    }

    public function apply(PageContext $page, SchemaGraph $graph, ?DocumentPort $document = null): void
    {
        if ($this->applied || !$this->flag('enable_schema')) {
            return;
        }

        $this->indexable = $page->indexable;
        if (!$page->indexable) {
            return;
        }

        $this->applied = true;

        $content  = $this->contentFor($page);
        $homeUrl  = $content->homeUrl();
        $ids      = NodeIds::fromSettings($this->settings, $homeUrl);
        $business = new BusinessEntityNode($this->settings, $this->owner, $ids, $this->imageCleaner, $this->siteTypes);
        $homeName = $page->isHomepage
            ? ($this->owner->forField('org_name') ?? SiteName::of($this->owner, (string) $document?->siteName()))
            : null;

        $this->page = $page;
        $this->ids  = $ids;

        $entity = $business->build();
        if ($entity !== null) {
            $graph->fillCore(SchemaGraph::SLOT_BUSINESS, $entity, self::SOURCE);
        }

        if ($page->isHomepage && $this->flag('website_schema_enabled')) {
            $node = (new WebSiteNode($ids, $business))->build($homeUrl, $homeName);
            if ($node !== null) {
                $graph->fillCore(SchemaGraph::SLOT_WEBSITE, $node, self::SOURCE);
            }
        }

        $trail      = $this->trailOf($page, $content);
        $pageUrl    = $this->pageUrl($page);
        $breadcrumb = null;

        if ($this->flag('breadcrumb_schema_enabled')) {
            $breadcrumb = (new BreadcrumbNode($ids))->build($trail, $homeUrl, $pageUrl, $this->languageHomeOf($page));
            if ($breadcrumb !== null) {
                $graph->fillCore(SchemaGraph::SLOT_BREADCRUMB, $breadcrumb, self::SOURCE);
            }
        }

        $located = [];
        foreach ($this->locations as $port) {
            foreach ($port->locationNodes($page, $this->siteShape, $ids, $entity) as $node) {
                if ($graph->append($node, self::SOURCE)) {
                    $located[] = $node;
                }
            }
        }
        $about = $this->pageAbout?->about($located) ?? $entity;

        $facts    = $page->isArticle() ? $content->articleFacts($page->entityId) : null;
        $language = $this->contentLanguageOf($page);

        $webPage = null;
        if ($this->flag('webpage_schema_enabled')) {
            $webPage = (new WebPageNode($ids))->build(
                $pageUrl,
                $this->pageName($page, $facts, $trail, $homeName),
                $this->languageCodes->documentCode($language),
                $about,
                $breadcrumb
            );
        }

        if ($facts !== null && $this->flag('article_schema_enabled')) {
            $node = (new ArticleNode($ids, $business, $this->languageCodes))->build(
                $facts,
                $pageUrl,
                $language,
                $webPage
            );
            if ($node !== null && $graph->fillCore(SchemaGraph::SLOT_ARTICLE, $node, self::SOURCE)) {
                $webPage?->set('mainEntity', SchemaNode::reference($node->type(), $node->id()));
            }
        }

        if ($facts === null) {
            $this->appendPageEntities($page, $graph, $pageUrl, $ids, $entity, $webPage);
        }

        if ($webPage !== null) {
            $graph->fillCore(SchemaGraph::SLOT_WEBPAGE, $webPage, self::SOURCE);
        }

        $this->appendExtras($page, $graph, $ids, $business);
    }

    private function appendPageEntities(PageContext $page, SchemaGraph $graph, string $pageUrl, NodeIds $ids, ?SchemaNode $business, ?SchemaNode $webPage): void
    {
        foreach ($this->pageEntities as $port) {
            foreach ($port->entitiesOf($page, $pageUrl, $ids, $business) as $node) {
                if ($graph->append($node, self::SOURCE) && $webPage !== null && $webPage->property('mainEntity') === null && $node->id() !== '') {
                    $webPage->set('mainEntity', SchemaNode::reference($node->type(), $node->id()));
                }
            }
        }
    }

    /** @phpstan-return list<BreadcrumbStep> */
    private function trailOf(PageContext $page, ContentPort $content): array
    {
        $trail = $content->breadcrumbTrail();
        if ($trail !== [] || $page->isHomepage) {
            return $trail;
        }
        foreach ($this->pageTrails as $port) {
            $trail = $port->trailOf($page);
            if ($trail !== []) {
                return $trail;
            }
        }

        return [];
    }

    private function languageHomeOf(PageContext $page): ?BreadcrumbStep
    {
        if ($this->languageHomes === null || $page->language === '') {
            return null;
        }

        try {
            return $this->languageHomes->languageHome($page->language);
        } catch (\Throwable) {
            return null;
        }
    }

    private function contentLanguageOf(PageContext $page): string
    {
        try {
            $language = trim((string) $this->contentLanguage?->contentLanguage($page));
        } catch (\Throwable) {
            $language = '';
        }

        if ($language !== '') {
            return $language;
        }

        return $page->language !== '' ? $page->language : $page->siteDefaultLanguage;
    }

    private function contentFor(PageContext $page): ContentPort
    {
        return new TranslatedContent(
            $this->content,
            $this->translations,
            $page->language !== '' ? $page->language : $page->siteDefaultLanguage
        );
    }

    private function appendExtras(
        PageContext $page,
        SchemaGraph $graph,
        NodeIds $ids,
        BusinessEntityNode $business
    ): void {
        $pageUrl = $this->pageUrl($page);

        $type = BusinessTypes::resolve($this->rawSetting('schema_type'));
        foreach ($this->siteTypes as $port) {
            foreach ($port->businessNodes($ids, $business, $type) as $node) {
                $graph->append($node, self::SOURCE);
            }
        }

        if (!$page->isArticle()) {
            return;
        }

        $articleInGraph = $graph->isCoreSlotFilled(SchemaGraph::SLOT_ARTICLE);
        foreach ($this->extraNodes as $port) {
            foreach ($port->articleNodes($this->translations, $page, $pageUrl, $ids, $business, $articleInGraph) as $node) {
                $graph->append($node, self::SOURCE);
            }
        }
    }

    public function seal(SchemaGraph $graph, HeadBlock $head, TextProviderPort $text, PageWords $words, string $document = ''): void
    {
        if ($this->sealed || !$this->flag('enable_schema')) {
            return;
        }
        $this->sealed = true;

        if ($this->indexable === false) {
            return;
        }

        $this->appendPageNodes($graph, $words, $document);

        $json = $graph->toJson($text);
        if ($json === '') {
            if ($graph->encodeError() !== '') {
                $head->noteSkip(
                    TextValue::ofKey(self::KEY_SKIPPED),
                    TextValue::ofKey(self::KEY_SKIPPED_UNRENDERABLE)
                );
            }

            return;
        }

        $safe = str_replace('<', self::LT_ESCAPE, $json);

        $head->pushSection(
            Section::SCHEMA,
            DataValue::of(
                '<script type="application/ld+json">' . $safe . '</script>',
                'a JSON-LD payload'
            ),
            self::SOURCE
        );
    }

    private function appendPageNodes(SchemaGraph $graph, PageWords $words, string $document): void
    {
        if ($this->page === null) {
            return;
        }

        $pageUrl       = $this->pageUrl($this->page);
        $contributions = [];
        foreach ($this->extraNodes as $port) {
            array_push($contributions, ...$port->pageNodes($this->page, $words, $pageUrl, $this->ids, $document));
        }

        foreach ([...$contributions, ...$this->extensionNodes($document, $pageUrl)] as $contribution) {
            $graph->append($contribution->node, $contribution->source);
        }
    }

    /** @phpstan-return list<SourcedNode> */
    private function extensionNodes(string $document, string $pageUrl): array
    {
        $nodes = [];
        foreach ($this->schemaNodes as $source => $port) {
            if (!$port instanceof SchemaNodesPort) {
                continue;
            }
            foreach ($port->nodesFor($document, $pageUrl) as $node) {
                $nodes[] = new SourcedNode($node, (string) $source);
            }
        }

        return $nodes;
    }

    /**
     * @param list<\AiBoost\V1\Core\Cms\BreadcrumbStep> $trail
     */
    private function pageName(
        PageContext $page,
        ?\AiBoost\V1\Core\Cms\ArticleFacts $facts,
        array $trail,
        OwnerValue|ContentValue|null $homeName
    ): OwnerValue|ContentValue|null {
        if ($facts !== null) {
            $title = ContentValue::orNull('article', $facts->id, 'title', $facts->title);
            if ($title !== null) {
                return $title;
            }
        }

        $last = $trail === [] ? null : $trail[array_key_last($trail)];
        if ($last !== null) {
            $name = ContentValue::orNull(
                $page->entityKind !== '' ? $page->entityKind : 'menu',
                $page->entityId,
                'breadcrumb_leaf',
                $last->label
            );
            if ($name !== null) {
                return $name;
            }
        }

        return $homeName;
    }

    private function pageUrl(PageContext $page): string
    {
        $url = $page->canonical;

        $mapped = (new AdvancedSeoAnswers($this->advancedSeo, $this->settings))->canonicalOf($url);

        return trim($mapped) !== '' ? $mapped : $url;
    }

    private function rawSetting(string $key): string
    {
        $value = $this->settings[$key] ?? '';

        return \is_string($value) || \is_int($value) || \is_float($value) ? (string) $value : '';
    }

    private function flag(string $key): bool
    {
        $value = $this->settings[$key] ?? '';

        return (\is_string($value) || \is_int($value) ? (string) $value : '') === '1';
    }
}
