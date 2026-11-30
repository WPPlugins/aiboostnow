<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

use AiBoost\V1\Core\Output\Marker;

defined('ABSPATH') or die;

final class OurOutput
{
    public const NATIVE_SIGNALS = ['title', 'description', 'canonical', 'robots', 'hreflang'];

    private const RAW_TEXT_ELEMENTS = ['script', 'style', 'textarea', 'title', 'noscript'];

    public static function blocks(string $html): string
    {
        $mask = self::maskRawText($html);

        return self::blocksBetween($html, $mask, Marker::blockStart(), Marker::blockEnd())
            . self::quietBlocks($html, $mask);
    }

    /**
     * @return list<string> lowercased names, e.g. ['canonical', 'robots']
     */
    public static function nativeTags(string $html): array
    {
        $blocks = self::blocks($html);

        $record = '';
        if (preg_match('/' . preg_quote(Marker::NATIVE_RECORD_OPEN, '/') . '\s*(.*?)\s*-->/', $blocks, $m) === 1) {
            $record = $m[1];
        } elseif (preg_match('/' . preg_quote(Marker::QUIET_START_OPEN, '/') . '\s+(.*?)\s*-->/', $blocks, $m) === 1) {
            $record = $m[1];
        }
        if (trim($record) === '') {
            return [];
        }

        $names = [];
        foreach (preg_split('/,(?![^(]*\))/', $record) ?: [] as $item) {
            $item = strtolower(trim((string) $item));
            $item = trim(preg_replace('/\s*\(.*$/', '', $item) ?? $item);
            if ($item !== '' && !\in_array($item, $names, true)) {
                $names[] = $item;
            }
        }

        return $names;
    }

    public static function markedTags(string $html): string
    {
        $mask = self::maskRawText($html);
        if (!preg_match_all('#<([a-zA-Z][a-zA-Z0-9:._-]*)(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>#s', $mask, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
            return '';
        }

        $out = '';
        foreach ($m as $set) {
            [$masked, $offset] = $set[0];
            if (!Marker::tagHasMarkAttribute($masked)) {
                continue;
            }
            $length = \strlen($masked);
            $name   = strtolower($set[1][0]);
            if (\in_array($name, self::RAW_TEXT_ELEMENTS, true)) {
                $close = stripos($mask, '</' . $name, $offset + $length);
                if ($close !== false) {
                    $end    = \strpos($mask, '>', $close);
                    $length = ($end === false ? $close : $end + 1) - $offset;
                }
            }
            $out .= substr($html, $offset, $length) . "\n";
        }

        return $out;
    }

    /**
     * @param string $signal one of {@see NATIVE_SIGNALS}, or 'og' | 'schema' |
     */
    public static function weEmit(string $signal, string $html): bool
    {
        if (\in_array($signal, self::NATIVE_SIGNALS, true)) {
            foreach (self::nativeTags($html) as $recorded) {
                if (preg_match('/\b' . preg_quote($signal, '/') . '\b/', $recorded) === 1) {
                    return true;
                }
            }

            return false;
        }

        $block = strtolower(self::blocks($html));
        if (trim($block) === '') {
            $block = strtolower(self::markedTags($html));
        }

        return match ($signal) {
            'og'        => str_contains($block, 'og:') || str_contains($block, 'twitter:'),
            'schema'    => str_contains($block, 'application/ld+json'),
            'analytics' => str_contains($block, 'gtag') || str_contains($block, 'googletagmanager')
                           || str_contains($block, 'fbq'),
            default     => false,
        };
    }

    private static function maskRawText(string $html): string
    {
        $blank = static fn (string $s): string => str_repeat(' ', \strlen($s));

        foreach (self::RAW_TEXT_ELEMENTS as $tag) {
            $html = (string) preg_replace_callback(
                '#(<' . $tag . '\b[^>]*>)(.*?)(</' . $tag . '\s*>|$)#is',
                static fn (array $m): string => $m[1] . $blank($m[2]) . $m[3],
                $html
            );
        }

        return (string) preg_replace_callback(
            '#<[a-zA-Z][a-zA-Z0-9:._-]*(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>#s',
            static fn (array $m): string => (string) preg_replace_callback(
                '#"[^"]*"|\'[^\']*\'#s',
                static fn (array $v): string => $v[0][0] . $blank(substr($v[0], 1, -1)) . $v[0][0],
                $m[0]
            ),
            $html
        );
    }

    private static function blocksBetween(string $html, string $mask, string $start, string $end): string
    {
        $out    = '';
        $offset = 0;
        while (($from = strpos($mask, $start, $offset)) !== false) {
            $to = strpos($mask, $end, $from);
            if ($to === false) {
                break;
            }
            $from   = Marker::openingStart($mask, Marker::namedStartsBefore($mask, $from, $to), $to);
            $to    += \strlen($end);
            $out   .= substr($html, $from, $to - $from) . "\n";
            $offset = $to;
        }

        return $out;
    }

    private static function quietBlocks(string $html, string $mask): string
    {
        $out    = '';
        $offset = 0;
        $open   = Marker::QUIET_START_OPEN;
        $end    = Marker::QUIET_END;

        while (($from = strpos($mask, $open, $offset)) !== false) {
            $startEnd = strpos($mask, '-->', $from + \strlen($open));
            if ($startEnd === false) {
                break;
            }
            $to = strpos($mask, $end, $startEnd);
            if ($to === false) {
                break;
            }
            $candidates = Marker::quietStartsBefore($mask, $from, $startEnd + \strlen('-->'), $to);
            $from   = Marker::openingStart($mask, $candidates, $to);
            $to    += \strlen($end);
            $out   .= substr($html, $from, $to - $from) . "\n";
            $offset = $to;
        }

        return $out;
    }
}
