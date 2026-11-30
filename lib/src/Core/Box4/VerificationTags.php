<?php

/**
 * @package     AiBoost\V1\Core\Box4
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box4;

defined('ABSPATH') or die;

final class VerificationTags
{
    public const SETTING = 'enable_verification';

    public const ENGINES = [
        'Google' => ['codes' => 'gsc_verification_codes', 'meta' => 'google-site-verification'],
        'Bing'   => ['codes' => 'bing_verification_codes', 'meta' => 'msvalidate.01'],
    ];

    public const TOKEN_SHAPE = '/^[A-Za-z0-9_\-\.]{8,128}$/';

    public const PASTED_NAME_SHAPE = '/^[A-Za-z][A-Za-z0-9_\-\.:]*$/';

    public const PASTED_NAME_RESERVED = [
        'robots', 'googlebot', 'googlebot-news', 'bingbot', 'slurp', 'yandex',
        'description', 'keywords', 'referrer', 'viewport', 'generator', 'author',
        'rating', 'theme-color', 'charset', 'refresh',
    ];

    /**
     * @param array<string,mixed> $settings
     */
    public static function isEnabled(array $settings): bool
    {
        $raw = $settings[self::SETTING] ?? '';

        return (\is_string($raw) || \is_int($raw) ? (string) $raw : '') === '1';
    }

    public static function isValidToken(string $token): bool
    {
        return preg_match(self::TOKEN_SHAPE, trim($token)) === 1;
    }

    /**
     * @param array<string,mixed> $settings
     */
    public static function build(array $settings): string
    {
        if (!self::isEnabled($settings)) {
            return '';
        }

        $tags = [];
        foreach (self::ENGINES as $engine) {
            array_push($tags, ...self::metaTags($engine['meta'], (string) ($settings[$engine['codes']] ?? '')));
        }

        $facebook = trim((string) ($settings['fb_domain_verification'] ?? ''));
        if ($facebook !== '' && self::isValidToken($facebook)) {
            $tags[] = self::metaTag('facebook-domain-verification', $facebook);
        }

        foreach (self::pastedTags((string) ($settings['gsc_additional_html'] ?? '')) as $tag) {
            $tags[] = $tag;
        }

        return implode("\n", $tags);
    }

    /** @phpstan-return list<string> */
    private static function pastedTags(string $raw): array
    {
        if (trim($raw) === '' || !preg_match_all('/<meta\b[^>]*>/i', $raw, $found)) {
            return [];
        }

        $tags = [];

        foreach ($found[0] as $candidate) {
            if (preg_match('/\bhttp-equiv\s*=/i', $candidate) === 1) {
                continue;
            }
            if (preg_match('/\son[a-z]+\s*=/i', $candidate) === 1) {
                continue;
            }
            if (preg_match('/(?:javascript|vbscript|data)\s*:/i', $candidate) === 1) {
                continue;
            }
            if (preg_match('/\bname\s*=\s*(["\'])(.*?)\1/is', $candidate, $name) !== 1) {
                continue;
            }
            if (preg_match('/\bcontent\s*=\s*(["\'])(.*?)\1/is', $candidate, $content) !== 1) {
                continue;
            }
            $tagName = trim($name[2]);
            if (preg_match(self::PASTED_NAME_SHAPE, $tagName) !== 1) {
                continue;
            }
            if (\in_array(strtolower($tagName), self::PASTED_NAME_RESERVED, true)) {
                continue;
            }
            $value = trim(html_entity_decode($content[2], ENT_QUOTES, 'UTF-8'));
            if ($value === '') {
                continue;
            }
            $tags[] = self::metaTag($tagName, $value);
        }

        return $tags;
    }

    /** @phpstan-return list<string> every line the owner typed, usable or not */
    public static function lines(string $raw): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/[\r\n]+/', trim($raw)) ?: []),
            static fn (string $code): bool => $code !== ''
        ));
    }

    private static function metaTags(string $name, string $raw): array
    {
        $tags = [];

        foreach (self::lines($raw) as $code) {
            if (self::isValidToken($code)) {
                $tags[] = self::metaTag($name, $code);
            }
        }

        return $tags;
    }

    private static function metaTag(string $name, string $code): string
    {
        return '<meta name="' . $name . '" content="'
            . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '">';
    }
}
