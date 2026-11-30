<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

use AiBoost\V1\Core\Box0\AdvancedSeoPort;

defined('ABSPATH') or die;

final class IndexabilityPolicy
{
    public const RULE_KEYS = ['noindex_search', 'noindex_tag', 'noindex_author', 'noindex_date'];

    private const ARCHIVE_KEYS = [
        PageFacts::ARCHIVE_AUTHOR => 'noindex_author',
        PageFacts::ARCHIVE_DATE   => 'noindex_date',
    ];

    /**
     * @phpstan-param array<string,string> $noindexTypes
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<AdvancedSeoPort> $advancedSeo
     * @phpstan-param string $basePath
     * @phpstan-param list<string> $sefPrefixes
     * @phpstan-param array<string,string> $noindexArchives archive fact => the setting that keeps it out
     */
    public function __construct(
        private readonly array $noindexTypes = [],
        private readonly array $settings = [],
        private readonly array $advancedSeo = [],
        private readonly string $basePath = '',
        private readonly array $sefPrefixes = [],
        private readonly string $servedBare = '',
        private readonly array $noindexArchives = []
    ) {
    }

    /**
     * @param list<string> $sefPrefixes
     */
    public function withSiteShape(string $basePath, array $sefPrefixes, string $servedBare = ''): self
    {
        return new self($this->noindexTypes, $this->settings, $this->advancedSeo, $basePath, $sefPrefixes, $servedBare, $this->noindexArchives);
    }

    public function addressInLanguage(string $path, string $sefCode): string
    {
        $sefCode = mb_strtolower(trim($sefCode), 'UTF-8');
        $known   = array_map(static fn (string $code): string => mb_strtolower(trim($code), 'UTF-8'), $this->sefPrefixes);
        if ($sefCode === '' || $sefCode === $this->servedCode() || !\in_array($sefCode, $known, true)) {
            return $path;
        }

        return '/' . $sefCode . ($path === '/' ? '' : $path);
    }

    private function servedCode(): string
    {
        return mb_strtolower(trim($this->servedBare), 'UTF-8');
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<AdvancedSeoPort> $advancedSeo
     */
    public static function fromSettings(array $settings, array $advancedSeo = []): self
    {
        $types = [];
        if ((string) ($settings['noindex_search'] ?? '') === '1') {
            $types[PageType::SEARCH->value] = 'noindex_search';
        }
        if ((string) ($settings['noindex_tag'] ?? '') === '1') {
            $types[PageType::TAG->value] = 'noindex_tag';
        }
        $archives = [];
        foreach (self::ARCHIVE_KEYS as $archive => $key) {
            if ((string) ($settings[$key] ?? '') === '1') {
                $archives[$archive] = $key;
            }
        }

        return new self($types, $settings, array_values($advancedSeo), noindexArchives: $archives);
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<string> $keys
     * @phpstan-param list<AdvancedSeoPort> $advancedSeo
     */
    public static function fromSettingsOnly(array $settings, array $keys, array $advancedSeo = []): self
    {
        $only = [];
        foreach (self::ruleKeysWith($advancedSeo) as $key) {
            $only[$key] = \in_array($key, $keys, true) ? ($settings[$key] ?? '') : '';
        }

        return self::fromSettings($only, $advancedSeo);
    }

    /**
     * @phpstan-param list<AdvancedSeoPort> $advancedSeo
     * @phpstan-return list<string>
     */
    public static function ruleKeysWith(array $advancedSeo): array
    {
        $keys = self::RULE_KEYS;
        foreach ($advancedSeo as $port) {
            array_push($keys, ...$port->noindexPathKeys());
        }

        return array_values(array_unique($keys));
    }

    /** @phpstan-return list<string> */
    public function ruleKeys(): array
    {
        return self::ruleKeysWith($this->advancedSeo);
    }

    public function pathRuleKey(): string
    {
        foreach ($this->advancedSeo as $port) {
            foreach ($port->noindexPathKeys() as $key) {
                return $key;
            }
        }

        return '';
    }

    public function pathIsExcluded(string $path): bool
    {
        foreach ($this->advancedSeo as $port) {
            if ($port->noindexedBy($this->settings, $path, $this->basePath, $this->sefPrefixes, $this->servedBare) !== '') {
                return true;
            }
        }

        return false;
    }

    public function rulesIndex(string $path, PageType $type): bool
    {
        return !$this->pathIsExcluded($path) && $this->forRenderedPage($type)[0];
    }

    public function settingKeyFor(PageType $type): string
    {
        return $this->noindexTypes[$type->value] ?? '';
    }

    /**
     * @return array{0:bool,1:string}
     */
    public function forRenderedPage(PageType $type, bool $perPageNoindex = false, string $archive = ''): array
    {
        if ($perPageNoindex) {
            return [false, 'per-page noindex requested'];
        }

        if (isset($this->noindexTypes[$type->value])) {
            return [false, 'page type excluded by setting ' . $this->noindexTypes[$type->value]];
        }

        if ($archive !== '' && isset($this->noindexArchives[$archive])) {
            return [false, 'archive excluded by setting ' . $this->noindexArchives[$archive]];
        }

        return [true, ''];
    }

    /**
     * @return array{0:bool,1:string}
     */
    public function isIndexableItem(
        bool $published,
        bool $guestVisible,
        bool $withinPublishWindow,
        bool $excludedType = false
    ): array {
        if (!$published) {
            return [false, 'unpublished'];
        }
        if (!$withinPublishWindow) {
            return [false, 'outside publish window'];
        }
        if (!$guestVisible) {
            return [false, 'restricted access (not guest-visible)'];
        }
        if ($excludedType) {
            return [false, 'excluded page type'];
        }

        return [true, ''];
    }
}
