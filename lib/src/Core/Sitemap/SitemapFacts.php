<?php

/**
 * @package     AiBoost\V1\Core\Sitemap
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Sitemap;

defined('ABSPATH') or die;

final class SitemapFacts
{
    private const ROOTS = ['urlset', 'sitemapindex'];

    private const NS_IMAGE = 'http://www.google.com/schemas/sitemap-image/1.1';

    public static function rootElement(string $xml): string
    {
        $root = self::root($xml);

        return $root === null ? '' : strtolower($root->localName);
    }

    public static function isSitemap(string $xml): bool
    {
        return \in_array(self::rootElement($xml), self::ROOTS, true);
    }

    public static function isIndex(string $xml): bool
    {
        return self::rootElement($xml) === 'sitemapindex';
    }

    /** @return list<string> */
    public static function locs(string $xml): array
    {
        $root = self::root($xml);
        if ($root === null) {
            return [];
        }

        $namespace = $root->namespaceURI;
        $out       = [];

        foreach ($root->childNodes as $entry) {
            if (!($entry instanceof \DOMElement) || $entry->namespaceURI !== $namespace) {
                continue;
            }
            foreach ($entry->childNodes as $child) {
                if (
                    !($child instanceof \DOMElement)
                    || $child->namespaceURI !== $namespace
                    || strtolower($child->localName) !== 'loc'
                ) {
                    continue;
                }
                $value = trim($child->textContent);
                if ($value !== '') {
                    $out[] = $value;
                }
            }
        }

        return $out;
    }

    /** @return list<array{url:string,lastmod:string}> */
    public static function parts(string $xml): array
    {
        $root = self::root($xml);
        if ($root === null || strtolower($root->localName) !== 'sitemapindex') {
            return [];
        }

        $namespace = $root->namespaceURI;
        $out       = [];

        foreach ($root->childNodes as $entry) {
            if (!($entry instanceof \DOMElement) || $entry->namespaceURI !== $namespace) {
                continue;
            }
            $fields = ['loc' => '', 'lastmod' => ''];
            foreach ($entry->childNodes as $child) {
                if ($child instanceof \DOMElement && $child->namespaceURI === $namespace) {
                    $name = strtolower($child->localName);
                    if (\array_key_exists($name, $fields) && $fields[$name] === '') {
                        $fields[$name] = trim($child->textContent);
                    }
                }
            }
            if ($fields['loc'] !== '') {
                $out[] = ['url' => $fields['loc'], 'lastmod' => $fields['lastmod']];
            }
        }

        return $out;
    }

    /** @return list<string> */
    public static function imageLocs(string $xml): array
    {
        $root = self::root($xml);
        if ($root === null) {
            return [];
        }

        $out   = [];
        $found = $root->ownerDocument?->getElementsByTagNameNS(self::NS_IMAGE, 'loc');
        foreach ($found ?? [] as $node) {
            $value = trim($node->textContent);
            if ($value !== '') {
                $out[] = $value;
            }
        }

        return $out;
    }

    private static function root(string $xml): ?\DOMElement
    {
        $xml = ltrim($xml);
        if ($xml === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        $parsed   = $document->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($parsed === false || !($document->documentElement instanceof \DOMElement)) {
            return null;
        }

        return $document->documentElement;
    }
}
