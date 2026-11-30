<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

use AiBoost\V1\Core\Page\HeadFacts;

defined('ABSPATH') or die;

final class PageAnalysis
{
    public const CHECKS = [
        'https', 'title', 'meta_desc', 'canonical', 'og_title', 'og_description',
        'og_image', 'schema_jsonld', 'h1', 'robots_noindex', 'robots_txt',
        'sitemap_xml', 'img_alt',
    ];

    public const CHECK_SIGNAL = [
        'https'          => 'https',
        'title'          => 'title',
        'meta_desc'      => 'meta_desc',
        'canonical'      => 'canonical',
        'og_title'       => 'og',
        'og_description' => 'og',
        'og_image'       => 'og',
        'schema_jsonld'  => 'schema',
        'h1'             => 'h1',
        'robots_noindex' => 'noindex',
        'robots_txt'     => 'robots_txt',
        'sitemap_xml'    => 'sitemap',
        'img_alt'        => 'img_alt',
    ];

    /**
     * @var array<string,string> finding id => check id
     */
    public const FINDINGS = [
        'https_ok'                => 'https',
        'https_missing'           => 'https',
        'title_ok'                => 'title',
        'title_missing'           => 'title',
        'title_short'             => 'title',
        'title_long'              => 'title',
        'meta_desc_ok'            => 'meta_desc',
        'meta_desc_missing'       => 'meta_desc',
        'meta_desc_short'         => 'meta_desc',
        'meta_desc_long'          => 'meta_desc',
        'canonical_ok'            => 'canonical',
        'canonical_missing'       => 'canonical',
        'og_title_ok'             => 'og_title',
        'og_title_missing'        => 'og_title',
        'og_description_ok'       => 'og_description',
        'og_description_missing'  => 'og_description',
        'og_image_ok'             => 'og_image',
        'og_image_missing'        => 'og_image',
        'schema_ok'               => 'schema_jsonld',
        'schema_missing'          => 'schema_jsonld',
        'h1_ok'                   => 'h1',
        'h1_missing'              => 'h1',
        'h1_multiple'             => 'h1',
        'noindex_absent'          => 'robots_noindex',
        'noindex_present'         => 'robots_noindex',
        'noindex_header'          => 'robots_noindex',
        'robots_txt_ok'           => 'robots_txt',
        'robots_txt_missing'      => 'robots_txt',
        'robots_txt_unknown'      => 'robots_txt',
        'sitemap_declared'        => 'sitemap_xml',
        'sitemap_available'       => 'sitemap_xml',
        'sitemap_missing'         => 'sitemap_xml',
        'sitemap_unknown'         => 'sitemap_xml',
        'img_alt_ok'              => 'img_alt',
        'img_alt_missing'         => 'img_alt',
    ];

    private const TITLE_MIN = 30;
    private const TITLE_MAX = 60;

    private const DESC_MIN  = 100;
    private const DESC_MAX  = 160;

    /**
     * @param array{url?:string,html?:string,headers?:list<string>} $page   what the adapter fetched
     * @param array{robots?:string,sitemap?:string,sitemaps?:int} $site
     * @return array{url:string,checks:list<array<string,mixed>>,counts:array<string,int>,status:string}
     */
    public static function assess(array $page, array $site = []): array
    {
        $url  = (string) ($page['url'] ?? '');
        $html = (string) ($page['html'] ?? '');

        $visible = self::visibleMarkup($html);
        $head    = new RenderedHead($visible);

        $checks = [];

        $checks[] = str_starts_with(strtolower($url), 'https://')
            ? self::pass('https_ok')
            : self::finding('https_missing');

        $title = trim($head->title());
        $len   = self::length($title);
        if ($title === '') {
            $checks[] = self::finding('title_missing');
        } elseif ($len < self::TITLE_MIN) {
            $checks[] = self::finding('title_short', ['chars' => $len, 'min' => self::TITLE_MIN]);
        } elseif ($len > self::TITLE_MAX) {
            $checks[] = self::finding('title_long', ['chars' => $len, 'max' => self::TITLE_MAX]);
        } else {
            $checks[] = self::pass('title_ok', ['chars' => $len]);
        }

        $desc    = trim($head->metaDescription());
        $descLen = self::length($desc);
        if ($desc === '') {
            $checks[] = self::finding('meta_desc_missing');
        } elseif ($descLen < self::DESC_MIN) {
            $checks[] = self::finding('meta_desc_short', ['chars' => $descLen, 'min' => self::DESC_MIN]);
        } elseif ($descLen > self::DESC_MAX) {
            $checks[] = self::finding('meta_desc_long', ['chars' => $descLen, 'max' => self::DESC_MAX]);
        } else {
            $checks[] = self::pass('meta_desc_ok', ['chars' => $descLen]);
        }

        $canonical = trim($head->canonical());
        $checks[]  = $canonical === ''
            ? self::finding('canonical_missing')
            : self::pass('canonical_ok', ['url' => $canonical]);

        $social = $head->socialTags();
        foreach (['og:title' => 'og_title', 'og:description' => 'og_description', 'og:image' => 'og_image'] as $tag => $check) {
            $checks[] = trim((string) ($social[$tag] ?? '')) === ''
                ? self::finding($check . '_missing')
                : self::pass($check . '_ok');
        }

        $nodes    = JsonLdExtractor::nodes($html);
        $checks[] = $nodes === []
            ? self::finding('schema_missing')
            : self::pass('schema_ok', ['count' => \count($nodes)]);

        $h1 = preg_match_all('~<h1[\s>]~i', $visible);
        $h1 = $h1 === false ? 0 : $h1;
        if ($h1 === 0) {
            $checks[] = self::finding('h1_missing');
        } elseif ($h1 > 1) {
            $checks[] = self::finding('h1_multiple', ['count' => $h1]);
        } else {
            $checks[] = self::pass('h1_ok');
        }

        $checks[] = self::searchListing($visible, $page['headers'] ?? []);

        $checks[] = match ((string) ($site['robots'] ?? 'unknown')) {
            'served'  => self::pass('robots_txt_ok'),
            'missing' => self::finding('robots_txt_missing'),
            default   => self::finding('robots_txt_unknown'),
        };

        $checks[] = match ((string) ($site['sitemap'] ?? 'unknown')) {
            'declared'  => self::pass('sitemap_declared', ['count' => (int) ($site['sitemaps'] ?? 1)]),
            'available' => self::pass('sitemap_available'),
            'missing'   => self::finding('sitemap_missing'),
            default     => self::finding('sitemap_unknown'),
        };

        $missingAlt = self::imagesWithoutAlt($visible);
        $checks[]   = $missingAlt === 0
            ? self::pass('img_alt_ok')
            : self::finding('img_alt_missing', ['count' => $missingAlt]);

        $counts = self::tally($checks);

        return [
            'url'    => $url,
            'checks' => $checks,
            'counts' => $counts,
            'status' => ($counts[SignalSeverity::FAIL] + $counts[SignalSeverity::WARN]) > 0 ? 'attention' : 'ok',
        ];
    }

    /**
     * @return list<string>
     */
    public static function languageKeys(): array
    {
        $keys = [];

        foreach (self::CHECKS as $check) {
            $keys[] = self::checkKey($check);
            $keys[] = self::checkKey($check) . '_WHY';
        }

        foreach (self::FINDINGS as $id => $check) {
            $keys[] = self::findingKey($id);
            if (!self::isPass($id)) {
                $keys[] = self::findingKey($id) . '_ADVICE';
            }
        }

        return array_values(array_unique($keys));
    }

    public static function checkKey(string $check): string
    {
        return 'COM_AIBOOST_ANALYZER_CHECK_' . strtoupper($check);
    }

    public static function findingKey(string $id): string
    {
        return 'COM_AIBOOST_ANALYZER_FINDING_' . strtoupper($id);
    }

    public static function isPass(string $id): bool
    {
        return self::levelOf($id) === SignalSeverity::PASS;
    }

    public static function levelOf(string $id): string
    {
        $passing = ['noindex_absent', 'sitemap_declared', 'sitemap_available'];

        if (str_ends_with($id, '_ok') || \in_array($id, $passing, true)) {
            return SignalSeverity::PASS;
        }

        if (str_ends_with($id, '_unknown')) {
            return SignalSeverity::COULD_NOT_VERIFY;
        }

        if (str_ends_with($id, '_short') || str_ends_with($id, '_long') || $id === 'h1_multiple') {
            return SignalSeverity::WARN;
        }

        $check = self::FINDINGS[$id] ?? '';

        return SignalSeverity::missing(self::CHECK_SIGNAL[$check] ?? '');
    }

    /**
     * @param array<string,mixed> $values
     */
    private static function finding(string $id, array $values = []): array
    {
        $check = self::FINDINGS[$id] ?? '';
        $level = self::levelOf($id);

        return [
            'id'        => $id,
            'check'     => $check,
            'level'     => $level,
            'values'    => $values,
            'checkKey'  => self::checkKey($check),
            'whyKey'    => self::checkKey($check) . '_WHY',
            'textKey'   => self::findingKey($id),
            'adviceKey' => $level === SignalSeverity::PASS ? '' : self::findingKey($id) . '_ADVICE',
        ];
    }

    /** @param array<string,mixed> $values */
    private static function pass(string $id, array $values = []): array
    {
        return self::finding($id, $values);
    }

    /**
     * @param  list<array<string,mixed>> $checks
     * @return array<string,int>
     */
    private static function tally(array $checks): array
    {
        $counts = [];
        foreach (SignalSeverity::levels() as $level) {
            $counts[$level] = 0;
        }

        foreach ($checks as $check) {
            $level = (string) ($check['level'] ?? SignalSeverity::PASS);
            $counts[$level] = ($counts[$level] ?? 0) + 1;
        }

        return $counts;
    }

    /** @phpstan-param list<string> $headers */
    private static function searchListing(string $markup, array $headers): array
    {
        foreach (HeadFacts::metaRobots($markup) as $content) {
            if (HeadFacts::hidesPage($content)) {
                return self::finding('noindex_present', ['value' => $content]);
            }
        }

        foreach (HeadFacts::xRobotsTag($headers) as $value) {
            if (HeadFacts::hidesPage($value)) {
                return self::finding('noindex_header', ['value' => $value]);
            }
        }

        return self::pass('noindex_absent');
    }

    private static function length(string $value): int
    {
        return \function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : \strlen($value);
    }

    private static function visibleMarkup(string $html): string
    {
        $patterns = [
            '~<script\b[^>]*>.*?</script>~is',
            '~<style\b[^>]*>.*?</style>~is',
            '~<noscript\b[^>]*>.*?</noscript>~is',
            '~<template\b[^>]*>.*?</template>~is',
            '~<!--.*?-->~s',
        ];

        return (string) preg_replace($patterns, ' ', $html);
    }

    private static function imagesWithoutAlt(string $html): int
    {
        $tag = '~<img\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~i';

        if (preg_match_all($tag, $html, $tags) === false) {
            return 0;
        }

        $missing = 0;
        foreach ($tags[0] ?? [] as $one) {
            if (preg_match('~(?:\s|<img)\s*alt\s*=~i', $one) !== 1) {
                $missing++;
            }
        }

        return $missing;
    }
}
