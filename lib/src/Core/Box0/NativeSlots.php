<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

use AiBoost\V1\Core\Cms\ContentPort;
use AiBoost\V1\Core\Cms\DocumentPort;
use AiBoost\V1\Core\Cms\EntityContentPort;
use AiBoost\V1\Core\Cms\EntityFacts;
use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Output\HeadBlock;
use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Page\PageType;
use AiBoost\V1\Core\Page\RequestPort;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\OwnerValue;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class NativeSlots
{
    public const KEY_CANONICAL   = 'AIBOOST_V1_BOX0_NATIVE_CANONICAL';
    public const KEY_ROBOTS      = 'AIBOOST_V1_BOX0_NATIVE_ROBOTS';
    public const KEY_TITLE       = 'AIBOOST_V1_BOX0_NATIVE_TITLE';
    public const KEY_DESCRIPTION = 'AIBOOST_V1_BOX0_NATIVE_DESCRIPTION';
    public const KEY_HREFLANG    = 'AIBOOST_V1_BOX0_NATIVE_HREFLANG';

    public const KEY_SNIPPET_YIELDED = 'AIBOOST_V1_BOX0_SNIPPET_YIELDED';

    public const EMITTED_KEYS = [
        self::KEY_CANONICAL,
        self::KEY_ROBOTS,
        self::KEY_TITLE,
        self::KEY_DESCRIPTION,
        self::KEY_HREFLANG,
        self::KEY_SNIPPET_YIELDED,
    ];

    /**
     * @param array<string,mixed> $settings     machine values only — text goes through $owner
     * @param string              $categoryName the `{category}` token, '' when this page has none.
     * @param string              $year         the `{year}` token; '' means "this year". Injectable
     */
    public function __construct(
        private readonly array $settings,
        private readonly OwnerTextPort $owner,
        private readonly string $categoryName = '',
        private readonly string $year = '',
        private readonly array $alternates = [],
        /** @var list<AdvancedSeoPort> */
        private readonly array $advancedSeo = []
    ) {
    }

    public static function categoryOf(PageContext $page, RequestPort $request, ContentPort $content): string
    {
        if ($page->isArticle()) {
            return $request->categoryNameFor($page->entityId);
        }
        if ($page->type !== PageType::CATEGORY || !$content instanceof EntityContentPort) {
            return '';
        }

        return (string) $content->entityFacts(EntityFacts::KIND_CATEGORY, $page->entityId)?->title;
    }

    private bool $applied = false;

    public function apply(PageContext $page, DocumentPort $document, HeadBlock $head): void
    {
        if (!$document->isHtml()) {
            return;
        }

        if ($this->applied) {
            return;
        }
        $this->applied = true;

        $this->applyCanonical($page, $document, $head);
        $this->applyRobots($page, $document, $head);
        $this->applyTitle($page, $document, $head);
        $this->applyDescription($page, $document, $head);
        $this->applyAlternates($page, $document, $head);
    }

    private function applyAlternates(PageContext $page, DocumentPort $document, HeadBlock $head): void
    {
        if (!$page->indexable) {
            return;
        }

        $sets  = [];
        $holds = false;
        foreach ($this->alternates as $port) {
            $yields = $port->whenAnotherSetIsOn() === HeadAlternatesPort::THEIRS;
            $holds  = $holds || !$yields;
            $set    = $port->alternatesForPage($page);
            if ($set !== []) {
                $sets[] = ['set' => $set, 'yields' => $yields];
            }
        }
        if ($sets === []) {
            if ($holds) {
                $document->dropOtherLanguageLinks();
            }

            return;
        }

        if ($document->otherLanguageLinks() > 0) {
            $sets = array_filter($sets, static fn (array $entry): bool => !$entry['yields']);
            if ($sets === []) {
                return;
            }
            $document->dropOtherLanguageLinks();
        }

        $written = [];
        foreach ($sets as $entry) {
            foreach ($entry['set'] as $alternate) {
                if (isset($written[strtolower($alternate->hreflang)])) {
                    continue;
                }
                $written[strtolower($alternate->hreflang)] = true;
                $document->addAlternateLink(
                    DataValue::of($alternate->hreflang, 'language code — a fixed vocabulary'),
                    DataValue::of($alternate->href, 'alternate-language URL — an address, never translated')
                );
            }
        }

        $head->noteNative(TextValue::ofKey(self::KEY_HREFLANG));
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<AdvancedSeoPort> $advancedSeo
     */
    public static function canonicalWritten(array $settings, PageContext $page, array $advancedSeo = []): string
    {
        if (self::rawOf($settings, 'enable_titles') !== '1' || self::rawOf($settings, 'enable_canonical') !== '1') {
            return '';
        }

        $url = (new AdvancedSeoAnswers($advancedSeo, $settings))->canonicalOf($page->canonical);

        return trim($url) === '' ? '' : $url;
    }

    private function applyCanonical(PageContext $page, DocumentPort $document, HeadBlock $head): void
    {
        $url = self::canonicalWritten($this->settings, $page, $this->advancedSeo);

        if ($url === '') {
            return;
        }

        $document->addCanonicalLink(DataValue::of($url, 'canonical URL — an address, never translated'));
        $head->noteNative(TextValue::ofKey(self::KEY_CANONICAL));
    }

    private function applyRobots(PageContext $page, DocumentPort $document, HeadBlock $head): void
    {
        $ours = [];

        if (!$page->indexable) {
            $ours[] = 'noindex';
        }

        if ($this->flag('enable_titles')) {
            foreach ((new AdvancedSeoAnswers($this->advancedSeo, $this->settings))->robotsDirectives(TemplateResolver::pageTypeKey($page)) as $directive) {
                $ours[] = $directive;
            }
        }

        if ($ours === []) {
            return;
        }

        $merged = RobotsMetaDirectives::merge($document->metaData('robots'), $ours);

        if ($merged['skipped'] !== []) {
            $head->noteSkip(
                TextValue::ofKey(self::KEY_ROBOTS),
                TextValue::ofKey(self::KEY_SNIPPET_YIELDED)
            );
        }

        $restrictive = array_filter($merged['applied'], [RobotsMetaDirectives::class, 'isRestrictive']);
        if ($restrictive === []) {
            return;
        }

        $document->setMetaData('robots', DataValue::of($merged['value'], 'robots directives — a fixed vocabulary'));
        $head->noteNative(TextValue::ofKey(self::KEY_ROBOTS));
    }

    private function applyTitle(PageContext $page, DocumentPort $document, HeadBlock $head): void
    {
        if (!$this->flag('enable_titles')) {
            return;
        }

        $template = TemplateResolver::resolve(
            $this->owner,
            TemplateTokens::TITLE_PREFIX,
            TemplateResolver::pageTypeKey($page)
        );

        if ($template === null) {
            return;
        }

        $substitutions = [
            '{page_title}'      => $document->title(),
            '{page_title_only}' => $document->pageTitleOnly(),
            '{site_name}'       => $document->siteName(),
            '{separator}'       => $this->separator(),
            '{category}'        => trim($this->categoryName),
            '{year}'            => $this->year(),
        ];

        $title = $this->singleSpaced($this->compose($template->value(), $substitutions));
        $title = $this->truncate($title, $this->manifestNumber('title_template_maxlen'));

        $value = OwnerValue::orNull($template->settingKey(), $this->emittable($title));
        if ($value === null) {
            return;
        }

        $document->setTitle($value);
        $head->noteNative(TextValue::ofKey(self::KEY_TITLE));
    }

    private function applyDescription(PageContext $page, DocumentPort $document, HeadBlock $head): void
    {
        if (!$this->flag('enable_titles')) {
            return;
        }

        $template = TemplateResolver::resolve(
            $this->owner,
            TemplateTokens::META_DESC_PREFIX,
            TemplateResolver::pageTypeKey($page)
        );

        if ($template === null) {
            return;
        }

        $description = $this->compose($template->value(), [
            '{description}' => trim($document->metaData('description')),
            '{site_name}'   => $document->siteName(),
            '{separator}'   => $this->separator(),
            '{year}'        => $this->year(),
        ]);

        $description = $this->truncate($description, $this->manifestNumber('meta_desc_maxlen'));

        $value = OwnerValue::orNull($template->settingKey(), $this->emittable($description));
        if ($value === null) {
            return;
        }

        $document->setMetaData('description', $value);
        $head->noteNative(TextValue::ofKey(self::KEY_DESCRIPTION));
    }

    /**
     * @param array<string,string> $substitutions
     */
    private function compose(string $template, array $substitutions): string
    {
        $composed = strtr($template, $substitutions);

        $anyEmpty = false;
        foreach ($substitutions as $token => $value) {
            if (trim($value) === '' && str_contains($template, $token)) {
                $anyEmpty = true;
                break;
            }
        }
        if (!$anyEmpty) {
            return trim($composed);
        }

        $separator = trim($this->separator());
        if ($separator === '') {
            return trim($composed);
        }

        $quoted   = preg_quote($separator, '/');
        $composed = (string) preg_replace('/(\s*' . $quoted . '\s*){2,}/u', ' ' . $separator . ' ', $composed);

        $composed = trim($composed);
        while ($composed !== '' && str_starts_with($composed, $separator)) {
            $composed = trim(mb_substr($composed, mb_strlen($separator)));
        }
        while ($composed !== '' && str_ends_with($composed, $separator)) {
            $composed = trim(mb_substr($composed, 0, mb_strlen($composed) - mb_strlen($separator)));
        }

        return $composed;
    }

    private function singleSpaced(string $value): string
    {
        return (string) preg_replace('/[ \t\r\n\f\v]+/', ' ', $value);
    }

    private function emittable(string $value): string
    {
        return preg_match('/[\p{L}\p{N}]/u', $value) === 1 ? $value : '';
    }

    private function year(): string
    {
        $given = trim($this->year);

        return $given !== '' ? $given : date('Y');
    }

    private function flag(string $key): bool
    {
        return $this->raw($key) === '1';
    }

    private function raw(string $key): string
    {
        return self::rawOf($this->settings, $key);
    }

    /** @phpstan-param array<string,mixed> $settings */
    private static function rawOf(array $settings, string $key): string
    {
        $value = $settings[$key] ?? '';

        return \is_string($value) || \is_int($value) || \is_float($value) ? (string) $value : '';
    }

    private function manifestNumber(string $key): int
    {
        $value = $this->raw($key);
        if ($value === '') {
            $value = Registry::find($key)?->default ?? '';
        }

        return $value === '' ? 0 : (int) $value;
    }

    private function separator(): string
    {
        $raw = $this->raw('title_separator');

        return $raw !== '' ? $raw : (Registry::find('title_separator')?->default ?? '');
    }

    private function truncate(string $text, int $max): string
    {
        if ($max <= 0 || mb_strlen($text) <= $max) {
            return $text;
        }

        return mb_substr($text, 0, $max - 1) . '…';
    }
}
