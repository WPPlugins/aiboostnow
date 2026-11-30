<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

use AiBoost\V1\Core\Ai\ContentSignals;
use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class RobotsTxt
{
    public const NAME = 'robots.txt';

    public const DIST_NAME = 'robots.txt.dist';

    public const SITEMAP_PATH = '/sitemap.xml';


    public const ALLOW = 'allow';
    public const BLOCK = 'block';

    public const KEY_MANAGED_NOTE   = 'AIBOOST_V1_ROBOTS_MANAGED_NOTE';
    public const KEY_HEADING_AI     = 'AIBOOST_V1_ROBOTS_HEADING_AI';
    public const KEY_HEADING_SEO    = 'AIBOOST_V1_ROBOTS_HEADING_SEO';
    public const KEY_HEADING_SITEMAP = 'AIBOOST_V1_ROBOTS_HEADING_SITEMAP';
    public const KEY_DEFAULT_ALLOW  = 'AIBOOST_V1_ROBOTS_DEFAULT_ALLOW';
    public const KEY_AI_SEARCH_LET_IN = 'AIBOOST_V1_ROBOTS_AI_SEARCH_LET_IN';

    /** @var list<string> */
    public const ANSWERING_PURPOSES = [CrawlerCatalogue::PURPOSE_SEARCH, CrawlerCatalogue::PURPOSE_BROWSING];

    public const EMITTED_KEYS = [
        self::KEY_MANAGED_NOTE,
        self::KEY_HEADING_AI,
        self::KEY_HEADING_SEO,
        self::KEY_HEADING_SITEMAP,
        self::KEY_DEFAULT_ALLOW,
        self::KEY_AI_SEARCH_LET_IN,
        ContentSignals::KEY_HEADING,
    ];

    public static function isEnabled(array $settings): bool
    {
        return self::raw($settings, 'enable_robots') === '1';
    }

    /**
     * @return array<string,string> crawler id => self::ALLOW | self::BLOCK
     */
    public static function rules(array $settings): array
    {
        $chosen = self::chosenRules($settings);

        $out = [];
        foreach (CrawlerCatalogue::all() as $crawler) {
            $out[$crawler->id] = $chosen[$crawler->id] ?? self::ALLOW;
        }

        return $out;
    }

    public static function lines(
        array $settings,
        string $baseUrl,
        bool $answersReach = true
    ): RobotsLines {
        $lines = new RobotsLines();
        $lines->comment(TextValue::ofKey(self::KEY_MANAGED_NOTE));

        if (!self::isEnabled($settings) || MasterSwitch::isSilent($settings)) {
            return $lines;
        }

        $rules = self::rules($settings);

        self::family($lines, CrawlerCatalogue::FAMILY_AI, self::KEY_HEADING_AI, $rules, $answersReach);
        self::family($lines, CrawlerCatalogue::FAMILY_SCRAPER, self::KEY_HEADING_SEO, $rules, false);

        self::contentSignals($lines, $settings);
        self::sitemap($lines, $settings, $baseUrl);

        return $lines;
    }

    private static function contentSignals(RobotsLines $lines, array $settings): void
    {
        $value = ContentSignals::directiveValue($settings);
        if ($value === '') {
            return;
        }

        $lines->blank();
        $lines->comment(TextValue::ofKey(ContentSignals::KEY_HEADING));
        $lines->directive('User-agent', DataValue::of(
            '*',
            'the robots.txt wildcard product token - never translated'
        ));
        $lines->directive(ContentSignals::FIELD, DataValue::of(
            $value,
            'Cloudflare Content Signals the owner stated - a wire format, never translated'
        ));
    }

    /**
     * @param array<string,string> $rules
     */
    private static function family(
        RobotsLines $lines,
        string $family,
        string $headingKey,
        array $rules,
        bool $answersReach
    ): void {
        $blocked = [];
        foreach (CrawlerCatalogue::family($family) as $crawler) {
            if (($rules[$crawler->id] ?? self::ALLOW) === self::BLOCK) {
                $blocked[] = $crawler;
            }
        }

        $lines->blank();
        $lines->comment(TextValue::ofKey($headingKey));

        $letsAnswersIn = $answersReach && !self::blocksAnAnswer($blocked);
        if ($letsAnswersIn) {
            $lines->comment(TextValue::ofKey(self::KEY_AI_SEARCH_LET_IN));
        }

        if ($blocked === []) {
            if ($letsAnswersIn) {
                return;
            }
            $lines->comment(TextValue::ofKey(self::KEY_DEFAULT_ALLOW));

            return;
        }

        foreach ($blocked as $crawler) {
            $lines->blank();
            $lines->crawlerComment($crawler);
            $lines->directive('User-agent', DataValue::of(
                $crawler->userAgent,
                'a crawler product token as robots.txt matches it - never translated'
            ));
            $lines->directive('Disallow', DataValue::of(
                '/',
                'the robots.txt path pattern for the whole site'
            ));
        }
    }

    /** @phpstan-param list<Crawler> $blocked */
    private static function blocksAnAnswer(array $blocked): bool
    {
        foreach ($blocked as $crawler) {
            if (self::answers($crawler)) {
                return true;
            }
        }

        return false;
    }

    public static function answers(Crawler $crawler): bool
    {
        return \in_array($crawler->purposeKey, self::ANSWERING_PURPOSES, true);
    }

    public static function letsEveryAnswerIn(RobotsTruth $truth): bool
    {
        foreach (CrawlerCatalogue::all() as $crawler) {
            if (self::answers($crawler) && $truth->verdict($crawler)->blocked) {
                return false;
            }
        }

        return true;
    }

    private static function sitemap(
        RobotsLines $lines,
        array $settings,
        string $baseUrl
    ): void {
        if (self::raw($settings, 'enable_sitemap') !== '1') {
            return;
        }

        $base = self::asOrigin($baseUrl);
        if ($base === '') {
            return;
        }

        $lines->blank();
        $lines->comment(TextValue::ofKey(self::KEY_HEADING_SITEMAP));
        $lines->directive('Sitemap', DataValue::of(
            $base . self::SITEMAP_PATH,
            'the address of this site\'s sitemap - never translated'
        ));
    }

    public static function recordedSitemapBase(string $file): string
    {
        $block = ManagedBlock::ours($file);
        if ($block === '') {
            return '';
        }

        if (preg_match('/^[ \t]*Sitemap[ \t]*:[ \t]*(\S+)[ \t]*\r?$/mi', $block, $m) !== 1) {
            return '';
        }

        $value = $m[1];
        if (!str_ends_with($value, self::SITEMAP_PATH)) {
            return '';
        }

        return self::asOrigin(substr($value, 0, -\strlen(self::SITEMAP_PATH)));
    }

    public static function asOrigin(string $baseUrl): string
    {
        $base = rtrim(trim($baseUrl), '/');
        if ($base === '') {
            return '';
        }

        $parts = parse_url($base);
        if (!\is_array($parts)) {
            return '';
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return '';
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return '';
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if (
            preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $host) !== 1
            && preg_match('/^\[[0-9a-f:.]+\]$/', $host) !== 1
        ) {
            return '';
        }

        $port = '';
        if (isset($parts['port'])) {
            $number = (int) $parts['port'];
            if ($number < 1 || $number > 65535) {
                return '';
            }
            $port = ':' . $number;
        }

        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        if ($path !== '') {
            if (preg_match('#^(?:/[A-Za-z0-9._~%!$&\'()*+,;=:@-]+)+$#', $path) !== 1) {
                return '';
            }
            foreach (explode('/', trim($path, '/')) as $segment) {
                if ($segment === '.' || $segment === '..') {
                    return '';
                }
            }
        }

        return $scheme . '://' . $host . $port . $path;
    }

    /**
     * @return array<string,string> only the crawlers an owner has answered for
     */
    public static function chosenRules(array $settings): array
    {
        $fields = [
            'robots_bot_rules'     => CrawlerCatalogue::FAMILY_AI,
            'robots_scraper_rules' => CrawlerCatalogue::FAMILY_SCRAPER,
        ];

        $out = [];
        foreach ($fields as $key => $family) {
            $decoded = json_decode(self::raw($settings, $key), true);
            if (!\is_array($decoded)) {
                continue;
            }
            foreach ($decoded as $id => $rule) {
                if (!\is_string($id)) {
                    continue;
                }
                $crawler = CrawlerCatalogue::find($id);
                if ($crawler === null || $crawler->family !== $family) {
                    continue;
                }
                $normalised = \is_string($rule) ? self::normalise($rule) : null;
                if ($normalised !== null) {
                    $out[$crawler->id] = $normalised;
                }
            }
        }

        return $out;
    }

    private static function normalise(string $rule): ?string
    {
        $rule = strtolower(trim($rule));

        if ($rule === self::ALLOW) {
            return self::ALLOW;
        }
        if ($rule === self::BLOCK || $rule === 'disallow') {
            return self::BLOCK;
        }

        return null;
    }

    private static function raw(array $settings, string $key): string
    {
        $value = $settings[$key] ?? '';

        return \is_string($value) || \is_int($value) || \is_float($value) ? (string) $value : '';
    }
}
