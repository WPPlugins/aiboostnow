<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

use AiBoost\V1\Core\Host\HostFacts;

defined('ABSPATH') or die;

final class ManagedBlock
{
    public static function begin(): string
    {
        return self::beginOf(HostFacts::signingName());
    }

    public static function end(): string
    {
        return self::endOf(HostFacts::signingName());
    }

    public static function legacyBegin(): string
    {
        return '# BEGIN ' . HostFacts::signingName() . ' managed block (aiboostnow.com) - do not edit between these markers';
    }

    public static function legacyEnd(): string
    {
        return '# END ' . HostFacts::signingName() . ' managed block';
    }

    /** @phpstan-return list<array{0:string,1:string}> */
    public static function fences(): array
    {
        $fences = [[self::begin(), self::end()], [self::legacyBegin(), self::legacyEnd()]];
        foreach (HostFacts::siblingSigningNames() as $sibling) {
            $fences[] = [self::beginOf($sibling), self::endOf($sibling)];
        }

        return $fences;
    }

    private static function beginOf(string $name): string
    {
        return '# BEGIN ' . $name . ' - managed block (aiboostnow.com)';
    }

    private static function endOf(string $name): string
    {
        return '# END ' . $name . ' - managed block';
    }

    public static function has(string $file): bool
    {
        return $file !== '' && self::strip($file) !== $file;
    }

    public static function hasAnyGeneration(string $file): bool
    {
        return $file !== '' && self::stripEverythingOfOurs($file) !== $file;
    }

    public static function ours(string $file): ?string
    {
        if ($file === '') {
            return '';
        }

        $b = preg_quote(self::begin(), '/');
        $e = preg_quote(self::end(), '/');

        $found = preg_match(
            '/^' . $b . '[^\r\n]*\r?$(?:(?!^' . $b . '[^\r\n]*\r?$).)*?^' . $e . '[^\r\n]*\r?$/sm',
            $file,
            $m
        );

        if ($found === false) {
            return null;
        }

        return $found === 1 ? $m[0] : '';
    }

    public static function isReadable(string $file): bool
    {
        if ($file === '') {
            return true;
        }

        if (self::ours($file) === null) {
            return false;
        }

        foreach (self::fences() as [$begin, $end]) {
            if (self::removeFenceOrNull($file, $begin, $end) === null) {
                return false;
            }
        }

        return true;
    }

    public static function strip(string $file): string
    {
        return self::removeFence($file, self::begin(), self::end());
    }

    public static function stripEverythingOfOurs(string $file): string
    {
        foreach (self::fences() as [$begin, $end]) {
            $file = self::removeFence($file, $begin, $end);
        }

        return $file;
    }

    private static function removeFence(string $file, string $begin, string $end): string
    {
        return self::removeFenceOrNull($file, $begin, $end) ?? $file;
    }

    private static function removeFenceOrNull(string $file, string $begin, string $end): ?string
    {
        if ($file === '') {
            return '';
        }

        $b = preg_quote($begin, '/');
        $e = preg_quote($end, '/');

        $replaced = preg_replace('/(?:\r?\n)*^' . $b . '[^\r\n]*\r?$.*?^' . $e . '[^\r\n]*\r?$\r?\n?/sm', "\n", $file);
        if ($replaced === null) {
            return null;
        }
        $file = $replaced;

        $where = preg_match('/(?:\r?\n)*^' . $b . '[^\r\n]*\r?$/m', $file, $m, PREG_OFFSET_CAPTURE);
        if ($where === false) {
            return null;
        }
        if ($where === 1) {
            $offset = (int) $m[0][1];
            $closed = preg_match('/^' . $e . '/m', substr($file, $offset));
            if ($closed === false) {
                return null;
            }
            if ($closed !== 1) {
                $file = substr($file, 0, $offset);
            }
        }

        return $file;
    }

    public static function inject(string $file, string $block): string
    {
        $owner = rtrim(self::stripEverythingOfOurs($file));
        $block = rtrim($block);

        if ($owner === '') {
            return $block . "\n";
        }

        return $owner . "\n\n" . $block . "\n";
    }
}
