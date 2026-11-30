<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class CrawlerCatalogue
{
    public const FAMILY_AI      = 'ai';
    public const FAMILY_SCRAPER = 'scraper';

    /**
     * @var list<string>
     */
    public const TOKENS_WITH_SPACES = ['Screaming Frog SEO Spider'];

    public const NOTE_WEB_SEARCH      = 'AIBOOST_V1_ROBOTS_NOTE_WEB_SEARCH';
    public const NOTE_OWN_AUDIT       = 'AIBOOST_V1_ROBOTS_NOTE_OWN_AUDIT';
    public const NOTE_GOOGLE_EXTENDED = 'AIBOOST_V1_ROBOTS_NOTE_GOOGLE_EXTENDED';

    /** @var array<string,string> */
    private const NOTES = [
        'bingbot'         => self::NOTE_WEB_SEARCH,
        'petalbot'        => self::NOTE_WEB_SEARCH,
        'screamingfrog'   => self::NOTE_OWN_AUDIT,
        'sitebulb'        => self::NOTE_OWN_AUDIT,
        'siteauditbot'    => self::NOTE_OWN_AUDIT,
        'google-extended' => self::NOTE_GOOGLE_EXTENDED,
    ];

    public const DESCRIPTION_GOOGLE_EXTENDED = 'AIBOOST_V1_ROBOTS_DESCRIPTION_GOOGLE_EXTENDED';

    /** @var array<string,string> */
    private const DESCRIPTIONS = [
        'google-extended' => self::DESCRIPTION_GOOGLE_EXTENDED,
    ];

    public const PURPOSE_TRAINING = 'AIBOOST_V1_ROBOTS_PURPOSE_TRAINING';
    public const PURPOSE_SEARCH   = 'AIBOOST_V1_ROBOTS_PURPOSE_SEARCH';
    public const PURPOSE_BROWSING = 'AIBOOST_V1_ROBOTS_PURPOSE_BROWSING';
    public const PURPOSE_DATASET  = 'AIBOOST_V1_ROBOTS_PURPOSE_DATASET';
    public const PURPOSE_SEO      = 'AIBOOST_V1_ROBOTS_PURPOSE_SEO';
    public const PURPOSE_ADS      = 'AIBOOST_V1_ROBOTS_PURPOSE_ADS';

    /**
     * @var array<string,array{0:string,1:string,2:string,3:string}>
     */
    private const CRAWLERS = [
        'gptbot'             => ['GPTBot',              'OpenAI',        self::PURPOSE_TRAINING, self::FAMILY_AI],
        'oai-searchbot'      => ['OAI-SearchBot',       'OpenAI',        self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'chatgpt-user'       => ['ChatGPT-User',        'OpenAI',        self::PURPOSE_BROWSING, self::FAMILY_AI],
        'oai-adsbot'         => ['OAI-AdsBot',          'OpenAI',        self::PURPOSE_ADS,      self::FAMILY_AI],
        'claudebot'          => ['ClaudeBot',           'Anthropic',     self::PURPOSE_TRAINING, self::FAMILY_AI],
        'claude-searchbot'   => ['Claude-SearchBot',    'Anthropic',     self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'claude-user'        => ['Claude-User',         'Anthropic',     self::PURPOSE_BROWSING, self::FAMILY_AI],
        'perplexitybot'      => ['PerplexityBot',       'Perplexity',    self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'perplexity-user'    => ['Perplexity-User',     'Perplexity',    self::PURPOSE_BROWSING, self::FAMILY_AI],
        'amzn-searchbot'     => ['Amzn-SearchBot',      'Amazon',        self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'amzn-user'          => ['Amzn-User',           'Amazon',        self::PURPOSE_BROWSING, self::FAMILY_AI],
        'mistralai-index'    => ['MistralAI-Index',     'Mistral',       self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'mistralai-user'     => ['MistralAI-User',      'Mistral',       self::PURPOSE_BROWSING, self::FAMILY_AI],
        'mistralai-training' => ['MistralAI-Training',  'Mistral',       self::PURPOSE_TRAINING, self::FAMILY_AI],
        'google-extended'    => ['Google-Extended',     'Google',        self::PURPOSE_TRAINING, self::FAMILY_AI],
        'applebot-extended'  => ['Applebot-Extended',   'Apple',         self::PURPOSE_TRAINING, self::FAMILY_AI],
        'meta-externalagent' => ['meta-externalagent',  'Meta',          self::PURPOSE_TRAINING, self::FAMILY_AI],
        'meta-webindexer'    => ['meta-webindexer',     'Meta',          self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'meta-externalfetcher' => ['meta-externalfetcher', 'Meta',       self::PURPOSE_BROWSING, self::FAMILY_AI],
        'bingbot'            => ['bingbot',             'Microsoft',     self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'duckassistbot'      => ['DuckAssistBot',       'DuckDuckGo',    self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'youbot'             => ['YouBot',              'You.com',       self::PURPOSE_SEARCH,   self::FAMILY_AI],
        'amazonbot'          => ['Amazonbot',           'Amazon',        self::PURPOSE_TRAINING, self::FAMILY_AI],
        'ccbot'              => ['CCBot',               'Common Crawl',  self::PURPOSE_DATASET,  self::FAMILY_AI],
        'bytespider'         => ['Bytespider',          'ByteDance',     self::PURPOSE_TRAINING, self::FAMILY_AI],

        'ahrefsbot'          => ['AhrefsBot',                 'Ahrefs',         self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'semrushbot'         => ['SemrushBot',                'Semrush',        self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'dotbot'             => ['DotBot',                    'Moz',            self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'mj12bot'            => ['MJ12bot',                   'Majestic',       self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'blexbot'            => ['BLEXBot',                   'WebMeUp',        self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'rogerbot'           => ['rogerbot',                  'Moz',            self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'screamingfrog'      => ['Screaming Frog SEO Spider', 'Screaming Frog', self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'sitebulb'           => ['Sitebulb',                  'Sitebulb',       self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'siteauditbot'       => ['SiteAuditBot',              'Semrush',        self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'serpstatbot'        => ['SerpstatBot',               'Serpstat',       self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'petalbot'           => ['PetalBot',                  'Huawei',         self::PURPOSE_SEO, self::FAMILY_SCRAPER],
        'dataforseobot'      => ['DataForSeoBot',             'DataForSEO',     self::PURPOSE_SEO, self::FAMILY_SCRAPER],
    ];

    /**
     * @return list<Crawler>
     */
    public static function family(string $family): array
    {
        $out = [];
        foreach (self::CRAWLERS as $id => $row) {
            if ($row[3] === $family) {
                $out[] = self::make($id);
            }
        }

        return $out;
    }

    public static function all(): array
    {
        return array_merge(self::family(self::FAMILY_AI), self::family(self::FAMILY_SCRAPER));
    }

    public static function find(string $id): ?Crawler
    {
        $id = strtolower(trim($id));
        if (!isset(self::CRAWLERS[$id])) {
            return null;
        }

        return self::make($id);
    }

    private static function make(string $id): Crawler
    {
        [$ua, $vendor, $purposeKey, $family] = self::CRAWLERS[$id];

        return new Crawler($id, $ua, $vendor, $purposeKey, $family, self::noteKey($id), self::DESCRIPTIONS[$id] ?? $purposeKey);
    }

    public static function noteKey(string $id): string
    {
        $id = strtolower(trim($id));

        return self::NOTES[$id] ?? self::DESCRIPTIONS[$id] ?? '';
    }

    public static function noteKeys(): array
    {
        return array_values(array_unique(array_merge(array_values(self::NOTES), array_values(self::DESCRIPTIONS))));
    }

    public static function idForUserAgent(string $ua): ?string
    {
        $needle = strtolower(trim($ua));
        if ($needle === '') {
            return null;
        }

        foreach (self::CRAWLERS as $id => [$token]) {
            if (strtolower($token) === $needle) {
                return $id;
            }
        }

        return null;
    }

    public static function descriptionKeys(): array
    {
        return array_values(array_unique(array_values(self::DESCRIPTIONS)));
    }

    public static function purposeKeys(): array
    {
        return [
            self::PURPOSE_TRAINING,
            self::PURPOSE_SEARCH,
            self::PURPOSE_BROWSING,
            self::PURPOSE_DATASET,
            self::PURPOSE_SEO,
            self::PURPOSE_ADS,
        ];
    }
}
