<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

use AiBoost\V1\Core\Served\Crawler;
use AiBoost\V1\Core\Served\CrawlerCatalogue;
use AiBoost\V1\Core\Served\CrawlerVerdict;
use AiBoost\V1\Core\Served\RobotsTruth;
use AiBoost\V1\Core\Served\RobotsTxt;
use AiBoost\V1\Core\Served\SiteReach;

defined('ABSPATH') or die;

final class AiAccess
{
    public const PASS = 'pass';
    public const FAIL = 'fail';
    public const INFO = 'info';

    public const STATUS_OK        = 'ok';
    public const STATUS_ATTENTION = 'attention';

    public const ROWS = [
        'page_reachable',
        'robots_served',
        'search_bots',
        'browsing_bots',
        'training_bots',
        'x_robots_tag',
        'meta_robots',
    ];

    public const NOTE_GOOGLE_EXTENDED_BLOCKED = 'COM_AIBOOST_AUDIT_ROW_GOOGLE_EXTENDED_BLOCKED';
    public const NOTE_CLOUDFLARE              = 'COM_AIBOOST_AUDIT_ROW_CLOUDFLARE';
    public const NOTE_CLOUDFLARE_PART         = 'COM_AIBOOST_AUDIT_ROW_CLOUDFLARE_PART';

    public const ANSWER_COSTS = [
        'nosnippet' => 'COM_AIBOOST_AUDIT_ROW_NOSNIPPET',
        'noarchive' => 'COM_AIBOOST_AUDIT_ROW_NOARCHIVE',
    ];

    public const WATCHED_SEARCH_ENGINES = [
        'googlebot' => ['Googlebot', 'Google', 'COM_AIBOOST_AUDIT_ROW_GOOGLEBOT_BLOCKED'],
        'applebot'  => ['Applebot',  'Apple',  'COM_AIBOOST_AUDIT_ROW_APPLEBOT_BLOCKED'],
    ];

    public const SENTENCE_BOT_DIRECTIVE = [
        'meta_robots'  => 'COM_AIBOOST_AUDIT_ROW_BOT_DIRECTIVE',
        'x_robots_tag' => 'COM_AIBOOST_AUDIT_ROW_BOT_HEADER_DIRECTIVE',
    ];

    private const OTHER_NAMED_SEARCH_ENGINES = ['bingbot'];

    private const COLON_DIRECTIVES = ['max-snippet', 'max-image-preview', 'max-video-preview', 'unavailable_after'];

    private const PURPOSE_ROWS = [
        CrawlerCatalogue::PURPOSE_SEARCH   => 'search_bots',
        CrawlerCatalogue::PURPOSE_BROWSING => 'browsing_bots',
        CrawlerCatalogue::PURPOSE_TRAINING => 'training_bots',
    ];

    /**
     * @param array{status:string,http:?int,body:?string,reason:string,url:string,headers:list<string>} $page
     * @return array{status:string,checks:list<array<string,mixed>>,crawlers:list<array<string,mixed>>,blockedCount:int}
     */
    public static function assess(RobotsTruth $truth, array $page, ?SiteReach $reach = null, bool $robotsOn = true): array
    {
        $reach   ??= SiteReach::root();
        $reachable = ($page['status'] ?? '') === 'ok';
        $head      = $reachable ? new RenderedHead((string) ($page['body'] ?? '')) : null;

        $unread   = $robotsOn && $reach->robotsUnread();
        $verdicts = $unread ? [] : $truth->verdicts();
        $crawlers = $unread ? [] : self::crawlerRows($truth, $verdicts);

        $checks = [
            self::pageReachableRow($page, $reachable, $reachable && self::answersThroughCloudflare($page['headers'])),
            $unread
                ? ['id' => 'robots_served', 'level' => self::FAIL, 'managed' => false, 'unread' => true, 'rootLines' => $reach->rootRobotsLines()]
                : self::robotsServedRow($truth),
        ];

        foreach ($unread ? [] : self::PURPOSE_ROWS as $purposeKey => $rowId) {
            $checks[] = self::purposeRow($rowId, $purposeKey, $verdicts);
        }

        foreach ($unread ? [] : self::WATCHED_SEARCH_ENGINES as $id => [$userAgent, $vendor, $sentenceKey]) {
            $verdict = $truth->verdict(new Crawler($id, $userAgent, $vendor, CrawlerCatalogue::PURPOSE_SEARCH, ''));
            if ($verdict->blocked) {
                $checks[] = [
                    'id'          => $id,
                    'level'       => self::FAIL,
                    'sentenceKey' => $sentenceKey,
                    'userAgent'   => $userAgent,
                    'governedBy'  => $verdict->governedBy,
                    'line'        => $verdict->line,
                    'rule'        => $verdict->rule,
                ];
            }
        }

        $checks[] = self::xRobotsRow($page, $reachable);
        $checks[] = self::metaRobotsRow($head);

        foreach ($reachable ? self::botDirectiveRows($page, $head) : [] as $row) {
            $checks[] = $row;
        }

        $failed = 0;
        foreach ($checks as $row) {
            if (($row['level'] ?? '') === self::FAIL) {
                $failed++;
            }
        }

        return [
            'status'       => $failed === 0 ? self::STATUS_OK : self::STATUS_ATTENTION,
            'checks'       => $checks,
            'crawlers'     => $crawlers,
            'blockedCount' => \count(array_filter($crawlers, static fn (array $c): bool => $c['blocked'] === true)),
        ];
    }

    /**
     * @param  array<string,CrawlerVerdict> $verdicts
     * @return list<array<string,mixed>>
     */
    private static function crawlerRows(RobotsTruth $truth, array $verdicts): array
    {
        $rows = [];
        foreach (CrawlerCatalogue::all() as $crawler) {
            $verdict = $verdicts[$crawler->id] ?? null;
            if ($verdict === null) {
                continue;
            }
            $rows[] = [
                'id'             => $crawler->id,
                'userAgent'      => $crawler->userAgent,
                'vendor'         => $crawler->vendor,
                'purposeKey'     => $crawler->purposeKey,
                'family'         => $crawler->family,
                'blocked'        => $verdict->blocked,
                'decidedBy'      => $verdict->decidedBy,
                'governedBy'     => $verdict->governedBy,
                'line'           => $verdict->line,
                'rule'           => $verdict->rule,
                'overriddenLine' => $verdict->overriddenLine,
                'overriddenRule' => $verdict->overriddenRule,
                'ours'           => $verdict->decidedBy === CrawlerVerdict::SOURCE_MANAGED,
                'noteKey'        => $verdict->cloudflareBlocks ? self::NOTE_CLOUDFLARE_PART : '',
            ];
        }

        return $rows;
    }

    /**
     * @param array{status:string,http:?int,reason:string} $page
     * @return array<string,mixed>
     */
    private static function pageReachableRow(array $page, bool $reachable, bool $cloudflare): array
    {
        if ($reachable) {
            return [
                'id'      => 'page_reachable',
                'level'   => self::PASS,
                'http'    => $page['http'],
                'noteKey' => $cloudflare ? self::NOTE_CLOUDFLARE : '',
            ];
        }

        return [
            'id'     => 'page_reachable',
            'level'  => self::FAIL,
            'http'   => ($page['status'] ?? '') === 'refused' ? null : $page['http'],
            'reason' => (string) ($page['reason'] ?? ''),
        ];
    }

    /** @return array<string,mixed> */
    private static function robotsServedRow(RobotsTruth $truth): array
    {
        return $truth->isServed()
            ? ['id' => 'robots_served', 'level' => self::PASS, 'managed' => $truth->hasManagedBlock()]
            : ['id' => 'robots_served', 'level' => self::INFO, 'managed' => false];
    }

    /**
     * @param  array<string,CrawlerVerdict> $verdicts
     * @return array<string,mixed>
     */
    private static function purposeRow(string $rowId, string $purposeKey, array $verdicts): array
    {
        $blocked = [];
        $total   = 0;
        $noteKey = '';
        foreach (CrawlerCatalogue::all() as $crawler) {
            if ($crawler->purposeKey !== $purposeKey) {
                continue;
            }
            $total++;
            $verdict = $verdicts[$crawler->id] ?? null;
            if ($verdict !== null && $verdict->blocked) {
                $blocked[] = $crawler->userAgent;
                if ($crawler->id === 'google-extended') {
                    $noteKey = self::NOTE_GOOGLE_EXTENDED_BLOCKED;
                }
            }
        }

        $level = self::PASS;
        if ($blocked !== []) {
            $level = $purposeKey === CrawlerCatalogue::PURPOSE_TRAINING ? self::INFO : self::FAIL;
        }

        return [
            'id'      => $rowId,
            'level'   => $level,
            'total'   => $total,
            'blocked' => \count($blocked),
            'names'   => \array_slice($blocked, 0, 8),
            'noteKey' => $noteKey,
        ];
    }

    /**
     * @param array{headers:list<string>} $page
     * @return array<string,mixed>
     */
    private static function xRobotsRow(array $page, bool $reachable): array
    {
        if (!$reachable) {
            return ['id' => 'x_robots_tag', 'level' => self::INFO, 'looked' => false, 'value' => ''];
        }

        $values = [];
        foreach (self::xRobotsValues($page) as [$bot, $value]) {
            if ($bot === '') {
                $values[] = $value;
            }
        }
        $value = implode('; ', $values);

        if ($value === '') {
            return ['id' => 'x_robots_tag', 'level' => self::PASS, 'looked' => true, 'value' => ''];
        }

        return self::directiveRow('x_robots_tag', $value);
    }

    private static function metaRobotsRow(?RenderedHead $head): array
    {
        if ($head === null) {
            return ['id' => 'meta_robots', 'level' => self::INFO, 'looked' => false, 'value' => ''];
        }

        $value = $head->robots();
        if ($value === '') {
            return ['id' => 'meta_robots', 'level' => self::PASS, 'looked' => true, 'value' => ''];
        }

        return self::directiveRow('meta_robots', $value);
    }

    /** @phpstan-return array<string,mixed> */
    private static function directiveRow(string $id, string $value): array
    {
        $costs = self::keepsOut($value) ? [] : self::answerCosts($value);

        return [
            'id'          => $id,
            'level'       => self::keepsOut($value) || $costs !== [] ? self::FAIL : self::INFO,
            'looked'      => true,
            'value'       => $value,
            'sentenceKey' => $costs[0] ?? '',
            'noteKey'     => $costs[1] ?? '',
        ];
    }

    /** @phpstan-return list<string> */
    private static function answerCosts(string $value): array
    {
        $costs = [];
        foreach (self::ANSWER_COSTS as $directive => $key) {
            if (preg_match('/\b' . $directive . '\b/i', $value) === 1) {
                $costs[] = $key;
            }
        }

        return $costs;
    }

    /** @phpstan-param array{headers:list<string>} $page @phpstan-return list<array{0:string,1:string}> */
    private static function xRobotsValues(array $page): array
    {
        $out = [];
        foreach ($page['headers'] ?? [] as $line) {
            if (preg_match('~^X-Robots-Tag\s*:\s*(.*)$~i', trim((string) $line), $m) !== 1) {
                continue;
            }
            $value = trim($m[1]);
            $named = preg_match('~^([A-Za-z0-9._-]+)\s*:\s*(.*)$~', $value, $m) === 1 ? $m : [];
            if ($named !== [] && !\in_array(strtolower($named[1]), self::COLON_DIRECTIVES, true)) {
                $out[] = [$named[1], trim($named[2])];
                continue;
            }
            $out[] = ['', $value];
        }

        return $out;
    }

    /** @phpstan-param array{headers:list<string>} $page @phpstan-return list<array<string,mixed>> */
    private static function botDirectiveRows(array $page, ?RenderedHead $head): array
    {
        $bots  = self::namedBots();
        $found = [];
        foreach ($head === null ? [] : $head->botRobots($bots) as $bot => $value) {
            $found['meta_robots:' . strtolower($bot)] = ['meta_robots', $bot, $value];
        }
        foreach (self::xRobotsValues($page) as [$bot, $value]) {
            if ($bot === '' || !\in_array(strtolower($bot), $bots, true)) {
                continue;
            }
            $id         = 'x_robots_tag:' . strtolower($bot);
            $found[$id] = isset($found[$id])
                ? ['x_robots_tag', $found[$id][1], $found[$id][2] . ', ' . $value]
                : ['x_robots_tag', $bot, $value];
        }

        $rows = [];
        foreach ($found as $id => [$source, $bot, $value]) {
            if (!self::keepsOut($value) && self::answerCosts($value) === []) {
                continue;
            }
            $rows[] = [
                'id'          => $id,
                'level'       => self::FAIL,
                'looked'      => true,
                'source'      => $source,
                'bot'         => $bot,
                'value'       => $value,
                'sentenceKey' => self::SENTENCE_BOT_DIRECTIVE[$source],
                'params'      => ['bot' => $bot, 'value' => $value],
            ];
        }

        return $rows;
    }

    /** @phpstan-return list<string> */
    private static function namedBots(): array
    {
        $bots = array_merge(array_keys(self::WATCHED_SEARCH_ENGINES), self::OTHER_NAMED_SEARCH_ENGINES);
        foreach (CrawlerCatalogue::all() as $crawler) {
            if (RobotsTxt::answers($crawler)) {
                $bots[] = strtolower($crawler->userAgent);
            }
        }

        return array_values(array_unique($bots));
    }

    /** @phpstan-param list<string> $headers */
    private static function answersThroughCloudflare(array $headers): bool
    {
        foreach ($headers as $line) {
            $line = trim((string) $line);
            if (preg_match('~^cf-ray\s*:~i', $line) === 1 || preg_match('~^server\s*:\s*cloudflare\b~i', $line) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function keepsOut(string $value): bool
    {
        $value = strtolower($value);

        return str_contains($value, 'noindex') || preg_match('/\bnone\b/', $value) === 1;
    }
}
