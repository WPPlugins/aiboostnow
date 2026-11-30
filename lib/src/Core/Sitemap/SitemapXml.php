<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

use AiBoost\V1\Core\Box0\AdvancedSeoPort;
use AiBoost\V1\Core\Output\Marker;

defined('ABSPATH') or die;

final class SitemapXml
{
    public const NS_SITEMAP = 'http://www.sitemaps.org/schemas/sitemap/0.9';
    private const NS_XHTML   = 'http://www.w3.org/1999/xhtml';

    /**
     * @phpstan-param list<SitemapEntry> $entries
     * @phpstan-param list<AdvancedSeoPort> $advancedSeo
     */
    public static function urlset(array $entries, array $advancedSeo = []): string
    {
        $hasAlternates = false;
        foreach ($entries as $entry) {
            $hasAlternates = $hasAlternates || $entry->alternates !== [];
        }

        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="' . self::NS_SITEMAP . '" ' . Marker::SITEMAP_NS_ATTR;
        foreach ($advancedSeo as $port) {
            $out .= $port->urlsetNamespaces($entries);
        }
        if ($hasAlternates) {
            $out .= ' xmlns:xhtml="' . self::NS_XHTML . '"';
        }
        $out .= ">\n";

        foreach ($entries as $entry) {
            $out .= "  <url>\n";
            $out .= '    <loc>' . self::esc($entry->loc) . "</loc>\n";
            if ($entry->lastmod !== '') {
                $out .= '    <lastmod>' . self::esc($entry->lastmod) . "</lastmod>\n";
            }
            foreach ($entry->alternates as $alternate) {
                $out .= '    <xhtml:link rel="alternate" hreflang="' . self::esc($alternate->hreflang)
                    . '" href="' . self::esc($alternate->href) . "\"/>\n";
            }
            foreach ($advancedSeo as $port) {
                $out .= $port->entryLines($entry);
            }
            $out .= "  </url>\n";
        }

        return $out . "</urlset>\n";
    }

    /**
     * @param list<array{loc:string,lastmod:string}> $children
     */
    public static function index(array $children): string
    {
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<sitemapindex xmlns="' . self::NS_SITEMAP . '" ' . Marker::SITEMAP_NS_ATTR . ">\n";

        foreach ($children as $child) {
            $out .= "  <sitemap>\n";
            $out .= '    <loc>' . self::esc((string) $child['loc']) . "</loc>\n";
            $lastmod = SitemapDate::normaliseDate((string) ($child['lastmod'] ?? ''));
            if ($lastmod !== '') {
                $out .= '    <lastmod>' . self::esc($lastmod) . "</lastmod>\n";
            }
            $out .= "  </sitemap>\n";
        }

        return $out . "</sitemapindex>\n";
    }

    public static function esc(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value);
        if ($clean === null) {
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? $value;
        }

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
