<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

defined('ABSPATH') or die;

final class PageWords
{
    private const MAX_INPUT = 524288;

    private readonly string $html;

    private readonly string $text;

    public function __construct(string $document)
    {
        if (\strlen($document) > self::MAX_INPUT) {
            $document = substr($document, 0, self::MAX_INPUT);
        }

        $document = self::toValidUtf8($document);

        $this->html = self::visibleMarkup($document);
        $this->text = self::normalise(
            html_entity_decode(
                strip_tags(
                    self::orKeep(
                        preg_replace('#</(p|li|div|br|h[1-6]|td|th|tr)\s*>#i', "$0 ", $this->html),
                        $this->html
                    )
                ),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            )
        );
    }

    public static function none(): self
    {
        return new self('');
    }

    public function html(): string
    {
        return $this->html;
    }

    public function isEmpty(): bool
    {
        return $this->text === '';
    }

    public function carries(string $phrase): bool
    {
        $needle = self::normalise($phrase);

        return $needle !== '' && $this->text !== '' && str_contains($this->text, $needle);
    }

    private static function visibleMarkup(string $document): string
    {
        $document = self::orKeep(
            preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', ' ', $document),
            $document
        );
        $document = self::orKeep(preg_replace('#<!--.*?-->#s', ' ', $document), $document);

        $document = self::orKeep(
            preg_replace('#<(script|style)\b[^>]*>(?:(?!</\1\b).)*$#is', ' ', $document),
            $document
        );
        $document = self::orKeep(preg_replace('#<!--(?:(?!-->).)*$#s', ' ', $document), $document);

        $document = self::orKeep(
            preg_replace(
                '#<(template|noscript|select|datalist|iframe|video|audio|canvas|object)\b[^>]*>.*?</\1\s*>#is',
                ' ',
                $document
            ),
            $document
        );
        $document = self::orKeep(
            preg_replace('#<dialog\b(?![^>]*\bopen\b)[^>]*>.*?</dialog\s*>#is', ' ', $document),
            $document
        );

        $document = self::dropUnrendered($document);

        $document = self::orKeep(
            preg_replace('#<head\b[^>]*>.*?</head\s*>#is', ' ', $document),
            $document
        );

        $document = self::neutraliseAttributeMarkup($document);

        if (preg_match('#<body\b[^>]*>(.*)</body\s*>#is', $document, $m) === 1) {
            return trim($m[1]);
        }
        if (preg_match('#<body\b[^>]*>(.*)$#is', $document, $m) === 1) {
            return trim($m[1]);
        }

        return trim($document);
    }

    private static function dropUnrendered(string $document): string
    {
        $cheap = false;
        foreach (['hidden', 'display:none', 'display: none', 'visibility:hidden', '<dialog'] as $marker) {
            if (stripos($document, $marker) !== false) {
                $cheap = true;
                break;
            }
        }

        if (!$cheap) {
            return $document;
        }

        $dom  = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok   = $dom->loadHTML(
            '<?xml encoding="utf-8" ?>' . $document,
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$ok) {
            return $document;
        }

        $lower      = 'translate(@style, " ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")';
        $unrendered = (new \DOMXPath($dom))->query(
            '//*[@hidden]'
            . ' | //*[contains(' . $lower . ', "display:none")]'
            . ' | //*[contains(' . $lower . ', "visibility:hidden")]'
            . ' | //dialog[not(@open)]'
        );

        if ($unrendered === false || $unrendered->length === 0) {
            return $document;
        }

        $doomed = [];
        foreach ($unrendered as $node) {
            $doomed[] = $node;
        }
        foreach ($doomed as $node) {
            $node->parentNode?->removeChild($node);
        }

        $rebuilt = $dom->saveHTML();

        return \is_string($rebuilt) && trim($rebuilt) !== '' ? $rebuilt : $document;
    }

    private static function neutraliseAttributeMarkup(string $document): string
    {
        $escape = static fn (array $m): string =>
            $m[1] . str_replace(['<', '>'], ['&lt;', '&gt;'], $m[2]) . $m[3];

        $document = self::orKeep(
            preg_replace_callback('/(=\s*")([^"]*)(")/', $escape, $document),
            $document
        );

        return self::orKeep(
            preg_replace_callback("/(=\s*')([^']*)(')/", $escape, $document),
            $document
        );
    }

    private static function orKeep(?string $result, string $input): string
    {
        return $result ?? $input;
    }

    private static function toValidUtf8(string $document): string
    {
        if ($document === '' || preg_match('//u', $document) === 1) {
            return $document;
        }

        $converted = @mb_convert_encoding($document, 'UTF-8', 'UTF-8');

        return \is_string($converted) ? $converted : $document;
    }

    private static function normalise(string $text): string
    {
        $text = strtr($text, [
            "\u{00A0}" => ' ',
            "\u{202F}" => ' ',
            "\u{2018}" => "'",
            "\u{2019}" => "'",
            "\u{201A}" => "'",
            "\u{201C}" => '"',
            "\u{201D}" => '"',
            "\u{2013}" => '-',
            "\u{2014}" => '-',
            "\u{2212}" => '-',
            "\u{2026}" => '...',
        ]);

        $text = self::orKeep(preg_replace('/\s+/u', ' ', $text), $text);

        return trim(mb_strtolower($text, 'UTF-8'));
    }
}
