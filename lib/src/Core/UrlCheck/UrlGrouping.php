<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

final class UrlGrouping
{
    public const FLAGGED = 'flagged';

    /**
     * @var list<string>
     */
    public const GROUPS = [
        UrlVerdict::BROKEN,
        UrlVerdict::REDIRECT,
        UrlVerdict::UNREACHABLE,
        self::FLAGGED,
        UrlVerdict::OK,
        UrlVerdict::REFUSED,
    ];

    /**
     * @var list<string>
     */
    public const FLAGGING = [UrlProblems::NOINDEX, UrlProblems::THIN, UrlProblems::CANONICAL];

    /**
     * @return list<string>
     */
    public static function of(UrlVerdict $verdict): array
    {
        $out = [];

        if (\in_array($verdict->category, self::GROUPS, true)) {
            $out[] = $verdict->category;
        }
        if (array_intersect(UrlProblems::of($verdict), self::FLAGGING) !== []) {
            $out[] = self::FLAGGED;
        }

        return $out;
    }

    /**
     * @param  array<string,mixed>        $measured address → stored verdict
     * @return array<string,list<string>> address → the groups it is in
     */
    public static function byUrl(array $measured): array
    {
        $out = [];
        foreach ($measured as $url => $hit) {
            if (!\is_array($hit)) {
                continue;
            }
            $out[(string) $url] = self::of(UrlVerdict::fromArray($hit));
        }

        return $out;
    }

    /**
     * @param  list<string>               $urls  one per ROW, in row order
     * @param  array<string,list<string>> $byUrl {@see byUrl()}
     * @return array<string,int>
     */
    public static function counts(array $urls, array $byUrl): array
    {
        $out = ['all' => \count($urls)];
        foreach (self::GROUPS as $group) {
            $out[$group] = 0;
        }

        foreach ($urls as $url) {
            foreach ($byUrl[$url] ?? [] as $group) {
                $out[$group]++;
            }
        }

        return $out;
    }

    /**
     * @param list<string>               $urls
     * @param array<string,list<string>> $byUrl
     */
    public static function scanned(array $urls, array $byUrl): int
    {
        $out = 0;
        foreach ($urls as $url) {
            if (isset($byUrl[$url])) {
                $out++;
            }
        }

        return $out;
    }

    /**
     * @phpstan-param list<string> $urls
     * @phpstan-param array<string,list<string>> $byUrl
     */
    public static function addresses(array $urls, array $byUrl, string $group): int
    {
        $seen = [];
        foreach ($urls as $url) {
            if (\in_array($group, $byUrl[$url] ?? [], true)) {
                $seen[$url] = true;
            }
        }

        return \count($seen);
    }

    /**
     * @param  list<string>               $urls
     * @param  array<string,list<string>> $byUrl
     * @return list<int>
     */
    public static function keep(array $urls, array $byUrl, string $group): array
    {
        if ($group === '' || !\in_array($group, self::GROUPS, true)) {
            return array_keys($urls);
        }

        $out = [];
        foreach ($urls as $at => $url) {
            if (\in_array($group, $byUrl[$url] ?? [], true)) {
                $out[] = $at;
            }
        }

        return $out;
    }
}
