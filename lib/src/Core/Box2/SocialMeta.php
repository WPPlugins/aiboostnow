<?php

/**
 * @package     AiBoost\V1\Core\Box2
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box2;

use AiBoost\V1\Core\Box0\AdvancedSeoAnswers;
use AiBoost\V1\Core\Box0\AdvancedSeoPort;
use AiBoost\V1\Core\Cms\ArticleFacts;
use AiBoost\V1\Core\Cms\DocumentPort;
use AiBoost\V1\Core\Cms\EntityContentPort;
use AiBoost\V1\Core\Cms\EntityFacts;
use AiBoost\V1\Core\Cms\FeaturedImagePort;
use AiBoost\V1\Core\Cms\SocialContentPort;
use AiBoost\V1\Core\Cms\ShareImage;
use AiBoost\V1\Core\Cms\ShareImagePort;
use AiBoost\V1\Core\Cms\SocialOverrides;
use AiBoost\V1\Core\Language\LanguageCodes;
use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Output\HeadBlock;
use AiBoost\V1\Core\Output\Section;
use AiBoost\V1\Core\Page\PageContext;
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

final class SocialMeta
{
    public const SOURCE = 'core';



    public const KEY_SKIPPED_IMAGE = 'AIBOOST_V1_BOX2_IMAGE_SKIPPED';
    public const KEY_IMAGE_MISSING = 'AIBOOST_V1_BOX2_IMAGE_MISSING';

    public const EMITTED_KEYS = [self::KEY_SKIPPED_IMAGE, self::KEY_IMAGE_MISSING];

    private bool $applied = false;

    private bool $imageSkipped = false;

    private ?SocialTags $tags = null;

    private ?EntityFacts $entity = null;
    private ?EntityFacts $entityOverride = null;

    /** @param array<string,mixed> $settings */
    public function __construct(
        private readonly array $settings,
        private readonly OwnerTextPort $owner,
        private readonly SocialContentPort $content,
        private readonly ShareImagePort $images,
        private readonly ?EntityContentPort $entities = null,
        private readonly TranslationOverlayPort $translations = new NoTranslationOverlay(),
        private readonly ?ShareCardPort $shareCard = null,
        /** @var array<LocaleAlternatesPort> */
        private readonly array $localeAlternates = [],
        private readonly LanguageCodes $languageCodes = new LanguageCodes(),
        private readonly ?ImageReferenceCleaner $imageCleaner = null,
        /** @var list<AdvancedSeoPort> */
        private readonly array $advancedSeo = [],
        /** @var list<ShareObjectPort> */
        private readonly array $shareObjects = [],
        private readonly ?FeaturedImagePort $featuredImages = null
    ) {
    }

    public function apply(
        PageContext $page,
        DocumentPort $document,
        HeadBlock $head,
        TextProviderPort $text
    ): void {
        if (!$document->isHtml() || $this->applied) {
            return;
        }
        $this->applied = true;

        $openGraph = $this->flag('enable_opengraph');
        $twitter   = $this->flag('enable_twitter_cards');
        if (!$openGraph && !$twitter) {
            return;
        }

        $tags = $this->tags = new SocialTags();

        $article   = $this->articleFor($page);
        $subject   = $article ?? $this->pageOfTheList($page);
        $sharedId  = $subject->id ?? ($page->isArticle() ? $page->entityId : 0);
        $overrides = $sharedId > 0 ? $this->advanced()->articleOverrides($sharedId, $this->content) : null;

        $this->entity         = $this->entityFor($page);
        $this->entityOverride = $this->entities === null ? null : $this->advanced()->entityOverrides($page->entityKind, $page->entityId, $this->entities);

        $title       = $this->title($page, $document, $sharedId, $overrides);
        $description = $this->description($page, $document, $article, $sharedId, $overrides);
        $object      = $this->objectOf($page);
        $ogType      = $this->ogType($article, $overrides, $object);

        $this->addIdentity($tags, $page, $document, $ogType, $title, $description);
        $this->addImage($tags, $page, $article, $overrides);
        $this->addVideo($tags, $overrides);
        $this->addLocale($tags, $page);
        $this->addAccounts($tags);
        $this->addArticleMeta($tags, $page, $article, $ogType->value());
        $this->addObjectTags($tags, $object, $ogType->value());
        $this->addTwitter($tags, $overrides, $title, $description);

        $hasSubstance = $tags->hasProperty('og:title')
            || $tags->hasProperty('og:description')
            || $tags->hasProperty('og:image');

        if (!$hasSubstance) {
            return;
        }

        $markup = $tags->render($text, $openGraph, $twitter);
        if (trim($markup) === '') {
            return;
        }

        if ($this->imageSkipped) {
            $head->noteSkip(
                TextValue::ofKey(self::KEY_SKIPPED_IMAGE),
                TextValue::ofKey(self::KEY_IMAGE_MISSING)
            );
        }

        $head->pushSection(
            Section::SOCIAL,
            DataValue::of($markup, 'a rendered block of OpenGraph and Twitter-card meta tags'),
            self::SOURCE
        );
    }

    /**
     * @return list<array{0:string,1:string}>
     */
    public function humanValues(TextProviderPort $provider): array
    {
        return $this->tags?->humanValues($provider) ?? [];
    }

    private function addIdentity(
        SocialTags $tags,
        PageContext $page,
        DocumentPort $document,
        DataValue $ogType,
        OwnerValue|ContentValue|null $title,
        OwnerValue|ContentValue|null $description
    ): void {
        $tags->property('og:type', $ogType);

        $tags->property('og:url', DataValue::orNull(
            $this->pageUrl($page),
            'the page\'s own address — never translated'
        ));

        $tags->property(
            'og:site_name',
            SiteName::of($this->owner, $document->siteName())
        );

        $tags->property('og:title', $title);
        $tags->property('og:description', $description);
    }

    private function title(
        PageContext $page,
        DocumentPort $document,
        int $sharedId,
        ?SocialOverrides $overrides
    ): OwnerValue|ContentValue|null {
        return $this->valueOf($sharedId > 0 ? 'article' : null, $sharedId, 'og_title', $overrides?->title, $page)
            ?? $this->entityValue($page, 'og_title', $this->entityOverride?->title)
            ?? $this->filled(ShareCardPort::TITLE, $page)
            ?? $this->entityValue($page, 'title', $this->entity?->title)
            ?? ContentValue::orNull('site', 0, 'page_title', $document->title());
    }

    private function description(
        PageContext $page,
        DocumentPort $document,
        ?ArticleFacts $article,
        int $sharedId,
        ?SocialOverrides $overrides
    ): OwnerValue|ContentValue|null {
        return $this->valueOf($sharedId > 0 ? 'article' : null, $sharedId, 'og_description', $overrides?->description, $page)
            ?? $this->entityValue($page, 'og_description', $this->entityOverride?->description)
            ?? ($this->owner->forField('og_description_override') === null
                ? $this->ownOrFilledDescription($article, $page)
                : null)
            ?? $this->entityValue($page, 'description', $this->truncate(
                (string) $this->entity?->description,
                $this->manifestNumber('meta_desc_maxlen')
            ))
            ?? $this->owner->forField('og_description_override')
            ?? ContentValue::orNull('site', 0, 'page_description', $document->metaData('description'));
    }

    private function ownOrFilledDescription(?ArticleFacts $article, PageContext $page): ?ContentValue
    {
        if ($this->shareCard === null) {
            return null;
        }

        $own = $article === null
            ? null
            : ContentValue::orNull(
                'article',
                $article->id,
                'meta_description',
                $this->localised('article', $article->id, 'meta_description', $article->description, $page)
            );

        return $own ?? $this->filled(ShareCardPort::DESCRIPTION, $page);
    }

    private function filled(string $field, PageContext $page): ?ContentValue
    {
        $value = $this->shareCard?->valueFor($field, $page) ?? '';
        $kind  = \in_array($page->entityKind, ContentValue::KINDS, true) ? $page->entityKind : 'site';

        return ContentValue::orNull($kind, max(0, $page->entityId), $field, $value);
    }

    private function ogType(?ArticleFacts $article, ?SocialOverrides $overrides, ?ShareObject $object): DataValue
    {
        $type = $this->advanced()->ogType($article, $overrides);
        if ($type === '') {
            $type = $object->type ?? 'website';
        }

        return DataValue::of($type, 'an OpenGraph type token from a closed list');
    }

    private function objectOf(PageContext $page): ?ShareObject
    {
        foreach ($this->shareObjects as $port) {
            $object = $port->objectOf($page);
            if ($object !== null) {
                return $object;
            }
        }

        return null;
    }

    private function addObjectTags(SocialTags $tags, ?ShareObject $object, string $ogType): void
    {
        if ($object === null || $object->type !== $ogType) {
            return;
        }
        foreach ($object->tags as [$property, $value]) {
            $tags->addProperty($property, $value);
        }
    }

    private function addImage(
        SocialTags $tags,
        PageContext $page,
        ?ArticleFacts $article,
        ?SocialOverrides $overrides
    ): void {
        $default = ImagePath::normalise($this->owner->forField('default_og_image')?->value() ?? '', $this->imageCleaner);

        /** @var list<array{0:string,1:string}> $candidates */
        $candidates = [];
        $chain = [
            [$overrides?->image ?? '', 'override'],
            [$this->entityOverride?->imageUrl ?? '', 'entity_override'],
            [$this->entity?->imageUrl ?? '', 'entity'],
            [$article?->imageUrl ?? $this->featuredImageOf($page), 'article'],
            [$default, 'default'],
        ];

        foreach ($chain as [$raw, $step]) {
            $path = ImagePath::normalise((string) $raw, $this->imageCleaner);
            if ($path !== '') {
                $candidates[] = [$path, $step];
            }
        }

        if ($candidates === []) {
            return;
        }

        $image = null;
        $step  = '';
        foreach ($candidates as [$path, $which]) {
            $image = $this->images->resolve($path);
            if ($image instanceof ShareImage) {
                $step = $which;
                break;
            }
        }

        if (!$image instanceof ShareImage) {
            $this->imageSkipped = true;

            return;
        }

        $tags->property('og:image', DataValue::of($image->url, 'an image address — never translated'));
        $tags->name('twitter:image', DataValue::of($image->url, 'an image address — never translated'));

        if ($step === 'default') {
            $tags->property('og:image:alt', $this->owner->forField('default_og_image_alt'));
        }

        if ($image->width > 0) {
            $tags->property('og:image:width', DataValue::ofInt($image->width, 'a measured pixel count'));
        }
        if ($image->height > 0) {
            $tags->property('og:image:height', DataValue::ofInt($image->height, 'a measured pixel count'));
        }
        if (trim($image->mimeType) !== '') {
            $tags->property('og:image:type', DataValue::of($image->mimeType, 'an IANA media type'));
        }
    }

    private function featuredImageOf(PageContext $page): string
    {
        return $page->isArticle() ? (string) $this->featuredImages?->featuredImageOf($page->entityId) : '';
    }

    private function addVideo(SocialTags $tags, ?SocialOverrides $overrides): void
    {
        $tags->property('og:video', DataValue::orNull($overrides->video ?? '', 'a video address — never translated'));
    }

    private function addLocale(SocialTags $tags, PageContext $page): void
    {
        foreach ($this->advanced()->localeTags($page, array_values($this->localeAlternates), $this->languageCodes) as [$property, $value]) {
            $tags->addProperty($property, $value);
        }
    }

    private function addAccounts(SocialTags $tags): void
    {
        $tags->property('fb:app_id', DataValue::orNull(
            trim($this->raw('fb_app_id')),
            'a Facebook application id — a number, never translated'
        ));

        $handle = trim($this->raw('twitter_site_handle'));
        if ($handle !== '') {
            $tags->name('twitter:site', DataValue::of(
                str_starts_with($handle, '@') ? $handle : '@' . $handle,
                'an X/Twitter account handle — never translated'
            ));
        }
    }

    private function addArticleMeta(SocialTags $tags, PageContext $page, ?ArticleFacts $article, string $ogType): void
    {
        if ($article === null) {
            return;
        }

        $localised = fn (string $kind, int $id, string $field, string $value): string => $this->localised($kind, $id, $field, $value, $page);
        foreach ($this->advanced()->articleTags($ogType, $article, $this->content, $localised) as [$property, $value]) {
            $tags->addProperty($property, $value);
        }
    }

    private function addTwitter(
        SocialTags $tags,
        ?SocialOverrides $overrides,
        OwnerValue|ContentValue|null $title,
        OwnerValue|ContentValue|null $description
    ): void {
        $card = ($overrides?->twitterCard ?? '') !== '' ? (string) $overrides?->twitterCard : 'summary_large_image';

        if ($card === 'summary_large_image' && !$tags->hasProperty('og:image')) {
            $card = 'summary';
        }

        $tags->name('twitter:card', DataValue::of($card, 'a Twitter card type from a closed list'));
        $tags->name('twitter:title', $title);
        $tags->name('twitter:description', $description);
    }

    private function articleFor(PageContext $page): ?ArticleFacts
    {
        if (!$page->isArticle()) {
            return null;
        }

        return $this->content->articleFacts($page->entityId);
    }

    private function pageOfTheList(PageContext $page): ?ArticleFacts
    {
        if (!$page->listsOtherItems() || $page->entityKind !== 'article' || $page->entityId <= 0) {
            return null;
        }

        return $this->content->articleFacts($page->entityId);
    }

    private function entityFor(PageContext $page): ?EntityFacts
    {
        if ($page->entityId <= 0 || !\in_array($page->entityKind, EntityFacts::kinds(), true)) {
            return null;
        }

        return $this->entities?->entityFacts($page->entityKind, $page->entityId);
    }

    private function entityValue(PageContext $page, string $field, ?string $value): ?ContentValue
    {
        $entity = $this->entity ?? $this->entityOverride;

        return $this->valueOf($entity?->kind, (int) $entity?->id, $field, $value === null || trim($value) === '' ? null : $value, $page);
    }

    private function valueOf(?string $kind, int $id, string $field, ?string $value, PageContext $page): ?ContentValue
    {
        return $kind === null || $value === null ? null : ContentValue::orNull($kind, $id, $field, $this->localised($kind, $id, $field, $value, $page));
    }

    private function localised(
        string $kind,
        int $id,
        string $field,
        string $value,
        ?PageContext $page = null
    ): string {
        $language = $page === null
            ? ''
            : ($page->language !== '' ? $page->language : $page->siteDefaultLanguage);

        $overlay = $this->translations->overlay($kind, $id, $field, $language);

        return $overlay ?? $value;
    }

    private function truncate(string $text, int $max): string
    {
        if ($max <= 0 || mb_strlen($text) <= $max) {
            return $text;
        }

        return mb_substr($text, 0, $max - 1) . '…';
    }

    private function manifestNumber(string $key): int
    {
        $value = $this->raw($key);
        if ($value === '') {
            $value = Registry::find($key)?->default ?? '';
        }

        return $value === '' ? 0 : (int) $value;
    }

    private function pageUrl(PageContext $page): string
    {
        $url = $page->canonical;

        $mapped = $this->advanced()->canonicalOf($url);

        return trim($mapped) !== '' ? $mapped : $url;
    }

    private function advanced(): AdvancedSeoAnswers
    {
        return new AdvancedSeoAnswers($this->advancedSeo, $this->settings);
    }

    private function flag(string $key): bool
    {
        return $this->raw($key) === '1';
    }

    private function raw(string $key): string
    {
        $value = $this->settings[$key] ?? '';

        return \is_string($value) || \is_int($value) || \is_float($value) ? (string) $value : '';
    }
}
