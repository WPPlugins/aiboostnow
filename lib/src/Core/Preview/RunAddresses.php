<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

defined('ABSPATH') or die;

final class RunAddresses
{
    /**
     * @phpstan-param list<string> $urls
     * @phpstan-param list<string> $prefixes
     * @phpstan-return list<string>
     */
    public static function evenlyAcrossLanguages(
        array $urls,
        array $prefixes,
        string $basePath,
        int $cap,
        string $servedBare = ''
    ): array {
        $urls = array_values($urls);
        if (\count($prefixes) < 2 || \count($urls) <= $cap) {
            return \array_slice($urls, 0, $cap);
        }

        $languageOf = [];
        foreach ($urls as $at => $url) {
            $languageOf[$at] = self::languageOf($url, $basePath, $prefixes, $servedBare);
        }

        $share = array_fill_keys($prefixes, intdiv($cap, \count($prefixes)));
        $taken = [];
        foreach ($languageOf as $at => $language) {
            if ($language !== '' && $share[$language] > 0) {
                $share[$language]--;
                $taken[$at] = true;
            }
        }

        foreach (array_keys($urls) as $at) {
            if (\count($taken) >= $cap) {
                break;
            }
            $taken[$at] = true;
        }
        ksort($taken);

        $queues = array_fill_keys([...$prefixes, ''], []);
        foreach (array_keys($taken) as $at) {
            $queues[$languageOf[$at]][] = $urls[$at];
        }

        $turns = [];
        for ($round = 0; \count($turns) < \count($taken); $round++) {
            foreach ($queues as $queue) {
                if (isset($queue[$round])) {
                    $turns[] = $queue[$round];
                }
            }
        }

        return $turns;
    }

    /**
     * @phpstan-param list<string> $prefixes
     */
    private static function languageOf(string $url, string $basePath, array $prefixes, string $servedBare): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $base = '/' . trim($basePath, '/');
        $base = $base === '/' ? '/' : $base . '/';

        if (!str_starts_with($path . '/', $base)) {
            return '';
        }

        $segments = explode('/', substr($path, \strlen($base)));
        if ($segments[0] === 'index.php') {
            array_shift($segments);
        }
        $segment = $segments[0] ?? '';

        if (\in_array($segment, $prefixes, true)) {
            return $segment;
        }

        return \in_array($servedBare, $prefixes, true) ? $servedBare : '';
    }
}
