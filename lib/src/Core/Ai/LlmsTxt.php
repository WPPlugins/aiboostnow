<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Box1\BusinessTypes;
use AiBoost\V1\Core\Output\Marker;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class LlmsTxt
{
    private const SOCIAL_FIELDS = [
        'social_facebook'  => 'AIBOOST_V1_LLMS_SOCIAL_FACEBOOK',
        'social_instagram' => 'AIBOOST_V1_LLMS_SOCIAL_INSTAGRAM',
        'social_youtube'   => 'AIBOOST_V1_LLMS_SOCIAL_YOUTUBE',
        'social_twitter'   => 'AIBOOST_V1_LLMS_SOCIAL_TWITTER',
        'social_linkedin'  => 'AIBOOST_V1_LLMS_SOCIAL_LINKEDIN',
        'social_tiktok'    => 'AIBOOST_V1_LLMS_SOCIAL_TIKTOK',
    ];

    private const ABOUT_FIELDS = [
        'org_address_country' => 'AIBOOST_V1_LLMS_ABOUT_COUNTRY',
        'org_phone'           => 'AIBOOST_V1_LLMS_ABOUT_PHONE',
        'org_email'           => 'AIBOOST_V1_LLMS_ABOUT_EMAIL',
    ];

    /** @phpstan-param list<LlmsBusinessSectionsPort> $businessSections */
    public function __construct(
        private readonly AiSettings $settings,
        private readonly OwnerTextPort $owner,
        private readonly TextProviderPort $text,
        private readonly array $businessSections = []
    ) {
    }

    /**
     * @param LlmsContent $content everything the host could tell us about the site
     */
    public function shortFile(LlmsContent $content): ?string
    {
        if (!$this->settings->llmsIsEnabled()) {
            return null;
        }

        $sections = [
            ['AIBOOST_V1_LLMS_HEADING_PAGES', $content->pages],
            ['AIBOOST_V1_LLMS_HEADING_RECENT', self::firstItems($content->recent, $this->settings->recentArticleCount())],
        ];
        if ($this->settings->includesBusinessDetails()) {
            foreach ($this->businessSections as $port) {
                $sections[] = $port->llmsSection($content->baseUrl);
            }
        }

        return $this->file($content, $sections);
    }

    /**
     * @phpstan-param list<array{0:string,1:list<LlmsEntry>}> $sections
     * @phpstan-param (\Closure(LlmsEntry):string)|null $after
     */
    public function file(LlmsContent $content, array $sections, ?\Closure $after = null): string
    {
        $lines = $this->header($content);

        foreach ($sections as [$headingKey, $entries]) {
            $this->appendSection($lines, $headingKey, $entries, $after);
        }

        $this->appendAbout($lines);
        $this->appendSocials($lines);

        return $this->finish($lines);
    }

    /**
     * @phpstan-param  list<LlmsEntry> $entries
     * @phpstan-return list<LlmsEntry> the entries of the first $count items, each with every language version it has
     */
    private static function firstItems(array $entries, int $count): array
    {
        $items = [];
        $out   = [];
        foreach ($entries as $entry) {
            $item = $entry->item !== '' ? $entry->item : $entry->url;
            if (!isset($items[$item])) {
                if (\count($items) >= $count) {
                    continue;
                }
                $items[$item] = true;
            }
            $out[] = $entry;
        }

        return $out;
    }

    /**
     * @param  list<string> $lines
     * @return list<string>
     */
    private function header(LlmsContent $content): array
    {
        $lines = [];

        $name = $this->ownerValue('org_name');
        if ($name === '') {
            $name = $content->siteName;
        }

        if ($name === '') {
            $name = self::hostOf($content->baseUrl);
        }

        $lines[] = '# ' . self::oneLine($name);
        $lines[] = '';

        $description = $this->ownerValue('llms_description');
        if ($description === '') {
            $description = $this->ownerValue('org_description');
        }
        if ($description !== '') {
            $lines[] = '> ' . self::oneLine($description);
            $lines[] = '';
        }

        $lines[] = '> ' . $this->translate('AIBOOST_V1_LLMS_BASE_URL') . ': ' . $content->baseUrl;
        $lines[] = '';

        return $lines;
    }

    /**
     * @phpstan-param list<string>    $lines
     * @phpstan-param list<LlmsEntry> $entries
     * @phpstan-param (\Closure(LlmsEntry):string)|null $after
     */
    private function appendSection(array &$lines, string $headingKey, array $entries, ?\Closure $after = null): void
    {
        if ($entries === []) {
            return;
        }

        $lines[] = '## ' . $this->translate($headingKey);
        $lines[] = '';
        foreach ($entries as $entry) {
            $lines[] = $entry->toLine();

            $copy = $after === null ? '' : $after($entry);
            if ($copy !== '') {
                $lines[] = '';
                $lines[] = $copy;
                $lines[] = '';
            }
        }
        if (end($lines) !== '') {
            $lines[] = '';
        }
    }

    /** @param list<string> $lines */
    private function appendAbout(array &$lines): void
    {
        if (!$this->settings->includesBusinessDetails()) {
            return;
        }

        $rows = [];

        if (trim($this->settings->businessType()) !== '') {
            $rows[] = '- ' . $this->translate('AIBOOST_V1_LLMS_ABOUT_TYPE') . ': '
                . BusinessTypes::resolve($this->settings->businessType());
        }

        foreach (self::ABOUT_FIELDS as $field => $labelKey) {
            $value = $this->ownerValue($field);
            if ($value !== '') {
                $rows[] = '- ' . $this->translate($labelKey) . ': ' . self::oneLine($value);
            }
        }

        if ($rows === []) {
            return;
        }

        $lines[] = '## ' . $this->translate('AIBOOST_V1_LLMS_HEADING_ABOUT');
        $lines[] = '';
        foreach ($rows as $row) {
            $lines[] = $row;
        }
        $lines[] = '';
    }

    /** @param list<string> $lines */
    private function appendSocials(array &$lines): void
    {
        if (!$this->settings->includesBusinessDetails()) {
            return;
        }

        $rows = [];
        foreach (self::SOCIAL_FIELDS as $field => $labelKey) {
            $url = $this->ownerValue($field);
            if ($url === '') {
                continue;
            }
            if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                continue;
            }
            $rows[] = '- ' . $this->translate($labelKey) . ': ' . self::oneLine($url);
        }

        if ($rows === []) {
            return;
        }

        $lines[] = '## ' . $this->translate('AIBOOST_V1_LLMS_HEADING_SOCIAL');
        $lines[] = '';
        foreach ($rows as $row) {
            $lines[] = $row;
        }
        $lines[] = '';
    }

    private function ownerValue(string $field): string
    {
        $value = $this->owner->forField($field);

        return $value === null ? '' : self::oneLine($value->value());
    }

    private function translate(string $key): string
    {
        $value = trim($this->text->translate($key));

        return $value === '' ? $key : $value;
    }

    /** @param list<string> $lines */
    private function finish(array $lines): string
    {
        while ($lines !== [] && end($lines) === '') {
            array_pop($lines);
        }
        $lines[] = Marker::fileEnd($this->settings->hidesComments());

        return implode("\n", $lines) . "\n";
    }

    private static function oneLine(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', trim($value));
        $value = preg_replace('/ {2,}/u', ' ', $value) ?? $value;

        return trim($value);
    }

    private static function hostOf(string $url): string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $host !== '' ? $host : '';
    }
}
