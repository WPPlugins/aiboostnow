<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

use AiBoost\V1\Core\Http\SelfFetch;
use AiBoost\V1\Core\Page\HeadFacts;

defined('ABSPATH') or die;

final class UrlCheck
{
    public const THIN_CHARS = 150;

    public const MAX_HOPS = 5;

    /**
     * @param array{status:string,http:?int,body:?string,reason:string,url:string,headers:list<string>,chain:list<array{url:string,http:?int,nextUrl:string,refused:bool}>} $fetch
     */
    public static function assess(string $url, array $fetch, string $kind = '', string $title = ''): UrlVerdict
    {
        $chain    = $fetch['chain'] ?? [];
        $reason   = (string) ($fetch['reason'] ?? '');
        $body     = (string) ($fetch['body'] ?? '');
        $headers  = $fetch['headers'] ?? [];
        $finalUrl = (string) ($fetch['url'] ?? $url);

        $category = self::categorise((string) $fetch['status'], $reason, $fetch['http'], $chain);

        if ((string) $fetch['status'] !== 'ok' || $body === '') {
            return new UrlVerdict(
                $url,
                $finalUrl,
                $fetch['http'],
                $category,
                $chain,
                '',
                UrlVerdict::CANON_UNKNOWN,
                false,
                '',
                false,
                0,
                $reason,
                $kind,
                $title
            );
        }

        [$canonical, $canonicalStatus] = self::canonical($body, $finalUrl);
        [$noindex, $noindexFrom]       = self::noindex($body, $headers);
        $chars                          = HeadFacts::textLength($body);

        return new UrlVerdict(
            $url,
            $finalUrl,
            $fetch['http'],
            $category,
            $chain,
            $canonical,
            $canonicalStatus,
            $noindex,
            $noindexFrom,
            self::isThin($body, $chars),
            $chars,
            '',
            $kind,
            $title
        );
    }

    /**
     * @param list<array{url:string,http:?int,nextUrl:string,refused:bool}> $chain
     */
    private static function categorise(string $status, string $reason, ?int $http, array $chain): string
    {
        if ($status === 'ok') {
            return \count($chain) > 1 ? UrlVerdict::REDIRECT : UrlVerdict::OK;
        }

        if ($status === 'refused') {
            return match ($reason) {
                SelfFetch::REFUSED_REDIRECT   => UrlVerdict::REDIRECT,
                SelfFetch::REDIRECT_LOOP,
                SelfFetch::TOO_MANY_REDIRECTS => UrlVerdict::BROKEN,
                default                       => UrlVerdict::REFUSED,
            };
        }

        if ($http === null) {
            return UrlVerdict::UNREACHABLE;
        }

        return $http >= 300 && $http < 400 ? UrlVerdict::REDIRECT : UrlVerdict::BROKEN;
    }

    /** @return array{0:string,1:string} */
    private static function canonical(string $body, string $pageUrl): array
    {
        $found = HeadFacts::canonicalHrefs($body);

        if ($found === []) {
            return ['', UrlVerdict::CANON_MISSING];
        }
        if (\count($found) > 1) {
            return [implode(' | ', \array_slice($found, 0, 3)), UrlVerdict::CANON_MANY];
        }

        $href = $found[0];
        if (HeadFacts::sameAddress($href, $pageUrl)) {
            return [$href, UrlVerdict::CANON_OK];
        }

        $ours   = strtolower((string) parse_url($pageUrl, PHP_URL_HOST));
        $theirs = strtolower((string) parse_url($href, PHP_URL_HOST));

        return [$href, $theirs !== '' && $theirs !== $ours ? UrlVerdict::CANON_OFFSITE : UrlVerdict::CANON_ELSEWHERE];
    }

    /**
     * @param  list<string> $headers
     * @return array{0:bool,1:string}
     */
    private static function noindex(string $body, array $headers): array
    {
        $inMeta = false;
        foreach (HeadFacts::metaRobots($body) as $content) {
            if (HeadFacts::hidesPage($content)) {
                $inMeta = true;
                break;
            }
        }

        $inHeader = false;
        foreach (HeadFacts::xRobotsTag($headers) as $value) {
            if (HeadFacts::hidesPage($value)) {
                $inHeader = true;
                break;
            }
        }

        $where = match (true) {
            $inMeta && $inHeader => 'both',
            $inMeta              => 'meta',
            $inHeader            => 'header',
            default              => '',
        };

        return [$where !== '', $where];
    }

    private static function isThin(string $body, int $chars): bool
    {
        if ($chars >= self::THIN_CHARS) {
            return false;
        }

        if (preg_match('#<div\b[^>]*\bid\s*=\s*["\']?(root|app|__next|__nuxt|q-app)\b#i', $body) === 1) {
            return false;
        }

        return preg_match_all('#<script\b#i', $body) < 3;
    }
}
