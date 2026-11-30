<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

use AiBoost\V1\Core\Page\SitePath;

defined('ABSPATH') or die;

final class EndedUnderMenuItem
{
    /**
     * @phpstan-param array<string,mixed> $result
     * @phpstan-param list<array{id:int,path:string,language?:string}> $items
     * @phpstan-param array<string,string> $languages
     */
    public static function of(array $result, array $items, string $basePath, array $languages, string $bareTag): int
    {
        $ended = self::endedOn404($result);
        if ($ended === '') {
            return 0;
        }

        $path     = SitePath::reduce((string) parse_url($ended, PHP_URL_PATH), $basePath);
        $segments = explode('/', ltrim($path, '/'));
        $tag      = null;
        if ($languages !== []) {
            $code = $segments[0];
            $tag  = $languages[$code] ?? $bareTag;
            if (isset($languages[$code])) {
                array_shift($segments);
            }
        }
        $path = '/' . implode('/', $segments);
        $path = preg_replace('~\.[a-z0-9]+$~', '', $path) ?? $path;

        $seen = [];
        foreach ($items as $item) {
            $language = $item['language'] ?? '*';
            if ($tag === null || $language === '*' || $language === $tag) {
                $seen['/' . trim(mb_strtolower($item['path'], 'UTF-8'), '/')][] = $item['id'];
            }
        }

        $best   = 0;
        $length = 0;
        foreach ($seen as $under => $ids) {
            $under = (string) $under;
            if ($under === '/' || \strlen($under) < $length) {
                continue;
            }
            if ($path !== $under && !str_starts_with($path, $under . '/')) {
                continue;
            }
            if (!self::reachable($under, $seen)) {
                continue;
            }
            $best   = \count($ids) > 1 ? 0 : $ids[0];
            $length = \strlen($under);
        }

        return $best;
    }

    /**
     * @phpstan-param array<string,list<int>> $seen
     */
    private static function reachable(string $under, array $seen): bool
    {
        $above = $under;
        while (($cut = strrpos($above, '/')) > 0) {
            $above = substr($above, 0, $cut);
            if (!isset($seen[$above])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @phpstan-param list<array<string,mixed>> $results
     * @phpstan-param list<array{id:int,path:string,language?:string}> $items
     * @phpstan-param array<string,string> $languages
     * @phpstan-return list<array<string,mixed>>
     */
    public static function attach(array $results, array $items, string $basePath, array $languages, string $bareTag): array
    {
        foreach ($results as $at => $result) {
            $id = self::of($result, $items, $basePath, $languages, $bareTag);
            if ($id > 0) {
                $results[$at]['menuItem'] = $id;
            }
        }

        return $results;
    }

    /**
     * @phpstan-param array<string,mixed> $result
     */
    private static function endedOn404(array $result): string
    {
        $chain = \is_array($result['chain'] ?? null) ? $result['chain'] : [];
        $last  = end($chain);
        if (!\is_array($last) || (int) ($last['http'] ?? 0) !== 404 || (string) ($last['nextUrl'] ?? '') !== '') {
            return '';
        }

        return (string) ($last['url'] ?? '');
    }
}
