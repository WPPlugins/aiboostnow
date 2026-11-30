<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

defined('ABSPATH') or die;

final class TemplateTokens
{
    public const TITLE_PREFIX = 'title_template';

    public const META_DESC_PREFIX = 'meta_desc_template';

    /**
     * @var list<string>
     */
    public const TITLE_TOKENS = ['page_title', 'page_title_only', 'site_name', 'separator', 'category', 'year'];

    /**
     * @var list<string>
     */
    public const DESCRIPTION_TOKENS = ['description', 'site_name', 'separator', 'year'];

    public const TOKEN_PATTERN = '/\{([A-Za-z0-9_]+)\}/';

    /**
     * @return list<string> token names WITHOUT braces
     */
    public static function tokensFor(string $fieldKey): array
    {
        $key = trim($fieldKey);

        foreach ([self::TITLE_PREFIX => self::TITLE_TOKENS, self::META_DESC_PREFIX => self::DESCRIPTION_TOKENS] as $prefix => $tokens) {
            if (!str_starts_with($key, $prefix . '_')) {
                continue;
            }
            if (\in_array(substr($key, \strlen($prefix) + 1), TemplateResolver::PAGE_TYPES, true)) {
                return $tokens;
            }
        }

        return [];
    }

    public static function isTemplateField(string $fieldKey): bool
    {
        return self::tokensFor($fieldKey) !== [];
    }

    /**
     * @return list<string>
     */
    public static function extractTokens(string $template): array
    {
        if ($template === '' || !str_contains($template, '{')) {
            return [];
        }

        $found = [];
        if (preg_match_all(self::TOKEN_PATTERN, $template, $m)) {
            foreach ($m[1] as $name) {
                $token = '{' . $name . '}';
                if (!\in_array($token, $found, true)) {
                    $found[] = $token;
                }
            }
        }

        return $found;
    }

    /**
     * @return list<string> offending tokens WITH braces
     */
    public static function unknownTokens(string $template, string $fieldKey): array
    {
        $supported = self::tokensFor($fieldKey);
        if ($supported === []) {
            return [];
        }

        $unknown = [];
        foreach (self::extractTokens($template) as $token) {
            if (!\in_array(trim($token, '{}'), $supported, true)) {
                $unknown[] = $token;
            }
        }

        return $unknown;
    }

    public static function isSafeToApply(string $template, string $fieldKey): bool
    {
        return self::unknownTokens($template, $fieldKey) === [];
    }

    /**
     * @param  list<string> $fieldKeys every settings key the screen draws
     * @return array{fields:array<string,array{set:string}>,sets:array<string,array<string,string>>}
     */
    public static function forBootstrap(array $fieldKeys): array
    {
        $fields = [];
        foreach ($fieldKeys as $key) {
            $key = trim((string) $key);
            if (!self::isTemplateField($key)) {
                continue;
            }
            $fields[$key] = ['set' => str_starts_with($key, self::META_DESC_PREFIX) ? 'description' : 'title'];
        }

        $sets = [];
        foreach (['title' => self::TITLE_TOKENS, 'description' => self::DESCRIPTION_TOKENS] as $set => $tokens) {
            $sets[$set] = [];
            foreach ($tokens as $token) {
                $sets[$set][$token] = 'AIBOOST_V1_TOKEN_' . strtoupper($token) . '_HELP';
            }
        }

        return ['fields' => $fields, 'sets' => $sets];
    }
}
