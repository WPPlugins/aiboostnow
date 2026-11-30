<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

defined('ABSPATH') or die;

final class NodeIds
{
    public const PREFIX = 'aiboost-';

    public const FRAGMENTS = [
        '#aiboost-organization', '#aiboost-website', '#aiboost-webpage', '#aiboost-article', '#aiboost-breadcrumb',
        '#aiboost-faq', '#aiboost-services', '#aiboost-author', '#aiboost-event',
    ];

    public const LEGACY_FRAGMENTS = [
        '#organization', '#website', '#webpage', '#article', '#breadcrumb',
        '#faq', '#services', '#author', '#event',
    ];

    public static function isReserved(string $id): bool
    {
        $id = trim($id);
        if ($id === '') {
            return false;
        }
        foreach ([...self::FRAGMENTS, ...self::LEGACY_FRAGMENTS] as $fragment) {
            if (str_ends_with($id, $fragment)) {
                return true;
            }
        }

        return false;
    }

    public static function fragment(string $name): string
    {
        return '#' . self::PREFIX . $name;
    }

    public function __construct(
        private readonly string $base,
        private readonly string $siteUrl = ''
    ) {
    }

    /**
     * @param array<string,mixed> $settings
     * @param string              $homeUrl  the site's own home URL, used when the
     */
    public static function fromSettings(array $settings, string $homeUrl): self
    {
        $orgUrl = $settings['org_url'] ?? '';
        $orgUrl = \is_string($orgUrl) ? trim($orgUrl) : '';

        if (!self::isAddress($orgUrl)) {
            $orgUrl = '';
        }

        return new self(rtrim($orgUrl !== '' ? $orgUrl : $homeUrl, '/'), rtrim($homeUrl, '/'));
    }

    public static function isAddress(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('#^https?://#i', $url) !== 1) {
            return false;
        }
        $host = parse_url($url, PHP_URL_HOST);

        return \is_string($host) && $host !== '';
    }

    public function base(): string
    {
        return $this->base;
    }

    public function siteBase(): string
    {
        return $this->siteUrl !== '' ? $this->siteUrl : $this->base;
    }

    public function absoluteOnSite(string $path): string
    {
        $path = trim($path);
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/') && !str_starts_with($path, '//')) {
            return self::origin($this->siteBase()) . $path;
        }

        return $this->siteBase() . '/' . ltrim($path, '/');
    }

    private static function origin(string $url): string
    {
        $parts = parse_url($url);

        if (!\is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return rtrim($url, '/');
        }

        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    public static function anchored(string $url, string $fragment): string
    {
        if ((string) parse_url($url, PHP_URL_QUERY) !== '') {
            return $url . self::fragment($fragment);
        }

        return rtrim($url, '/') . '/' . self::fragment($fragment);
    }

    public function organization(): string
    {
        return $this->base . '/' . self::fragment('organization');
    }

    public function website(): string
    {
        return $this->base . '/' . self::fragment('website');
    }

    public function webPage(string $pageUrl): string
    {
        return self::anchored($pageUrl, 'webpage');
    }

    public function article(string $articleUrl): string
    {
        return self::anchored($articleUrl, 'article');
    }

    public function breadcrumb(string $pageUrl): string
    {
        return self::anchored($pageUrl, 'breadcrumb');
    }

    public function author(string $articleUrl): string
    {
        return self::anchored($articleUrl, 'author');
    }
}
