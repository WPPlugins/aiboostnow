<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class RobotsTxtReader
{
    /**
     * @var list<array{
     *     agents: list<string>,
     *     rules: list<array{field: string, pattern: string, line: int, raw: string}>
     * }>
     */
    private array $groups = [];

    /** @var list<string> Sitemap: directives declared anywhere in the file. */
    private array $sitemaps = [];

    public function __construct(string $content)
    {
        $this->parse($content);
    }

    private function parse(string $content): void
    {
        $current        = null;
        $expectingAgent = false;
        $lineNo         = 0;

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        foreach (preg_split('/\r\n|\r|\n/', $content) ?: [] as $rawLine) {
            $lineNo++;

            $line = trim(preg_replace('/#.*$/', '', $rawLine) ?? '');
            if ($line === '') {
                continue;
            }

            $split = preg_split('/\s*:\s*|\s+/', $line, 2);
            if (!\is_array($split) || \count($split) < 2) {
                continue;
            }
            [$field, $value] = $split;
            $field = strtolower(trim($field));
            $value = trim($value);

            if ($field === 'user-agent') {
                if ($current === null || !$expectingAgent) {
                    $this->groups[] = ['agents' => [], 'rules' => []];
                    $current        = array_key_last($this->groups);
                    $expectingAgent = true;
                }
                $token = self::productToken($value);
                if ($token !== '') {
                    $this->groups[$current]['agents'][] = $token;
                }
                continue;
            }

            if ($field === 'sitemap') {
                if ($value !== '') {
                    $this->sitemaps[] = $value;
                }
                continue;
            }

            if ($field === 'disallow' || $field === 'allow') {
                $expectingAgent = false;
                if ($current !== null && $value !== '') {
                    $this->groups[$current]['rules'][] = [
                        'field'   => $field,
                        'pattern' => $value,
                        'line'    => $lineNo,
                        'raw'     => trim($rawLine),
                    ];
                }
                continue;
            }

            $expectingAgent = false;
        }
    }

    public function hasGroupFor(string $bot): bool
    {
        return $this->mergedGroup($bot) !== null;
    }


    /**
     * @param string $bot  the User-agent product token, e.g. 'PerplexityBot'
     * @param string $path the path to test, '/' for "can it reach the site"
     * @return array{
     *     blocked: bool,
     *     agent: string,
     *     hasOwnGroup: bool,
     *     rule: array{field: string, pattern: string, line: int, raw: string}|null,
     *     overridden: array{field: string, pattern: string, line: int, raw: string}|null
     * }
     */
    public function evaluate(string $bot, string $path = '/'): array
    {
        $own      = $this->mergedGroup($bot);
        $group    = $own;
        $agent    = self::productToken($bot);

        if ($group === null) {
            $group = $this->mergedGroup('*');
            $agent = '*';
        }

        if ($group === null) {
            return [
                'blocked'     => false,
                'agent'       => $agent,
                'hasOwnGroup' => false,
                'rule'        => null,
                'overridden'  => null,
            ];
        }

        $bestAllow    = null;
        $bestDisallow = null;

        foreach ($group as $rule) {
            if (!self::pathMatches($rule['pattern'], $path)) {
                continue;
            }
            $len = strlen($rule['pattern']);
            if ($rule['field'] === 'allow') {
                if ($bestAllow === null || $len > strlen($bestAllow['pattern'])) {
                    $bestAllow = $rule;
                }
            } elseif ($bestDisallow === null || $len > strlen($bestDisallow['pattern'])) {
                $bestDisallow = $rule;
            }
        }

        if ($bestDisallow === null && $bestAllow === null) {
            return [
                'blocked'     => false,
                'agent'       => $agent,
                'hasOwnGroup' => $own !== null,
                'rule'        => null,
                'overridden'  => null,
            ];
        }

        if ($bestDisallow === null) {
            return [
                'blocked'     => false,
                'agent'       => $agent,
                'hasOwnGroup' => $own !== null,
                'rule'        => $bestAllow,
                'overridden'  => null,
            ];
        }

        if ($bestAllow === null) {
            return [
                'blocked'     => true,
                'agent'       => $agent,
                'hasOwnGroup' => $own !== null,
                'rule'        => $bestDisallow,
                'overridden'  => null,
            ];
        }

        $blocked = strlen($bestDisallow['pattern']) > strlen($bestAllow['pattern']);

        return [
            'blocked'     => $blocked,
            'agent'       => $agent,
            'hasOwnGroup' => $own !== null,
            'rule'        => $blocked ? $bestDisallow : $bestAllow,
            'overridden'  => $blocked ? $bestAllow : $bestDisallow,
        ];
    }

    /** @return list<string> */
    public function sitemaps(): array
    {
        return $this->sitemaps;
    }

    private static function productToken(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        foreach (\AiBoost\V1\Core\Served\CrawlerCatalogue::TOKENS_WITH_SPACES as $spaced) {
            if (strcasecmp($value, $spaced) === 0) {
                return strtolower($spaced);
            }
        }

        if ($value === '*') {
            return '*';
        }

        preg_match('/^[A-Za-z0-9_-]+/', $value, $m);

        return strtolower($m[0] ?? '');
    }

    /**
     * @return list<array{field: string, pattern: string, line: int, raw: string}>|null
     */
    private function mergedGroup(string $bot): ?array
    {
        $bot    = self::productToken($bot);
        $merged = null;
        foreach ($this->groups as $group) {
            if (in_array($bot, $group['agents'], true)) {
                $merged = array_merge($merged ?? [], $group['rules']);
            }
        }

        return $merged;
    }

    private static function pathMatches(string $pattern, string $path): bool
    {
        if ($pattern === '') {
            return false;
        }

        if ($path === '') {
            $path = '/';
        }

        if (!str_starts_with($pattern, '/') && !str_starts_with($pattern, '*')) {
            $pattern = '/' . $pattern;
        }

        $anchored = false;
        if (str_ends_with($pattern, '$')) {
            $anchored = true;
            $pattern  = substr($pattern, 0, -1);
        }

        $regex = '';
        foreach (explode('*', $pattern) as $i => $chunk) {
            if ($i > 0) {
                $regex .= '.*';
            }
            $regex .= preg_quote($chunk, '~');
        }

        $regex = '~^' . $regex . ($anchored ? '$' : '') . '~s';

        return preg_match($regex, $path) === 1;
    }
}
