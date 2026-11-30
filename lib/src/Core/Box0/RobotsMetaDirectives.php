<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

defined('ABSPATH') or die;

final class RobotsMetaDirectives
{
    public const AXIS_INDEX         = 'index';
    public const AXIS_FOLLOW        = 'follow';
    public const AXIS_SNIPPET       = 'snippet';
    public const AXIS_ARCHIVE       = 'archive';
    public const AXIS_IMAGE_INDEX   = 'imageindex';
    public const AXIS_IMAGE_PREVIEW = 'image-preview';
    public const AXIS_VIDEO_PREVIEW = 'video-preview';
    public const AXIS_TRANSLATE     = 'translate';
    public const AXIS_UNAVAILABLE   = 'unavailable_after';

    private const TIGHTEN_AXES = [self::AXIS_INDEX, self::AXIS_FOLLOW];

    /**
     * @var array<string, array<int,string>>
     */
    private const COMPOUND = [
        'none' => ['noindex', 'nofollow'],
        'all'  => ['index', 'follow'],
    ];

    /**
     * @var array<string,int>
     */
    private const RANK = [
        'index'    => 0,
        'noindex'  => 1,
        'follow'   => 0,
        'nofollow' => 1,
    ];

    /**
     * @return array<int,string>
     */
    public static function parse(string $value): array
    {
        return array_keys(self::parseWithOriginals($value));
    }

    /**
     * @return array<string,string> normalised directive => the author's spelling
     */
    public static function parseWithOriginals(string $value): array
    {
        $out = [];
        foreach (explode(',', $value) as $raw) {
            $original = trim($raw);
            if ($original === '') {
                continue;
            }
            $d     = (string) preg_replace('/\s*:\s*/', ':', strtolower($original));
            $parts = self::COMPOUND[$d] ?? null;

            foreach ($parts ?? [$d] as $part) {
                if (!array_key_exists($part, $out)) {
                    $out[$part] = $parts === null ? $original : $part;
                }
            }
        }

        return $out;
    }

    public static function axis(string $directive): string
    {
        $d = strtolower(trim($directive));

        switch (true) {
            case $d === 'index' || $d === 'noindex':
                return self::AXIS_INDEX;
            case $d === 'follow' || $d === 'nofollow':
                return self::AXIS_FOLLOW;
            case $d === 'nosnippet' || str_starts_with($d, 'max-snippet:'):
                return self::AXIS_SNIPPET;
            case $d === 'noarchive':
                return self::AXIS_ARCHIVE;
            case $d === 'noimageindex':
                return self::AXIS_IMAGE_INDEX;
            case str_starts_with($d, 'max-image-preview:'):
                return self::AXIS_IMAGE_PREVIEW;
            case str_starts_with($d, 'max-video-preview:'):
                return self::AXIS_VIDEO_PREVIEW;
            case $d === 'notranslate':
                return self::AXIS_TRANSLATE;
            case str_starts_with($d, 'unavailable_after:'):
                return self::AXIS_UNAVAILABLE;
        }

        return '';
    }

    public static function isRestrictive(string $directive): bool
    {
        $d    = strtolower(trim($directive));
        $axis = self::axis($d);

        if (in_array($axis, self::TIGHTEN_AXES, true)) {
            return (self::RANK[$d] ?? 0) > 0;
        }

        return $axis !== '';
    }

    /**
     * @param  string             $existing The current meta value ('' when unset).
     * @param  array<int,string>  $ours     Directives AI Boost wants to add.
     * @return array{value:string, applied:array<int,string>, skipped:array<int,string>}
     */
    public static function merge(string $existing, array $ours): array
    {
        $originals = self::parseWithOriginals($existing);
        $merged    = array_keys($originals);
        $display   = array_values($originals);
        $applied   = [];
        $skipped   = [];

        $occupied = [];
        foreach ($merged as $i => $d) {
            $axis = self::axis($d);
            if ($axis !== '' && !isset($occupied[$axis])) {
                $occupied[$axis] = $i;
            }
        }

        foreach ($ours as $raw) {
            $d = strtolower(trim((string) $raw));
            $d = (string) preg_replace('/\s*:\s*/', ':', $d);
            if ($d === '' || in_array($d, $merged, true)) {
                continue;
            }

            $axis = self::axis($d);
            if ($axis === '') {
                $skipped[] = $d;
                continue;
            }

            if (!isset($occupied[$axis])) {
                $merged[]        = $d;
                $display[]       = $d;
                $occupied[$axis] = array_key_last($merged);
                $applied[]       = $d;
                continue;
            }

            if (!in_array($axis, self::TIGHTEN_AXES, true)) {
                $skipped[] = $d;
                continue;
            }

            $current = $merged[$occupied[$axis]];
            if ((self::RANK[$d] ?? 0) > (self::RANK[$current] ?? 0)) {
                $merged[$occupied[$axis]]  = $d;
                $display[$occupied[$axis]] = $d;
                $applied[]                 = $d;
            } else {
                $skipped[] = $d;
            }
        }

        return [
            'value'   => implode(', ', $display),
            'applied' => $applied,
            'skipped' => $skipped,
        ];
    }
}
