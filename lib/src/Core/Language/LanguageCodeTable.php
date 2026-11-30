<?php

/**
 * @package     AiBoost\V1\Core\Language
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Language;

defined('ABSPATH') or die;

final class LanguageCodeTable
{
    public const MONTENEGRO_SEF = 'me';

    /** @var array<string,array{default:string,bySef:array<string,string>}> */
    public const TABLE = [
        'sr-yu' => ['default' => 'sr-Latn-RS', 'bySef' => [self::MONTENEGRO_SEF => 'sr-Latn-ME']],
    ];

    /** @var list<string> */
    public const WITHDRAWN_REGIONS = ['AN', 'BU', 'CS', 'DD', 'DY', 'HV', 'NH', 'NT', 'RH', 'SU', 'TP', 'VD', 'YD', 'YU', 'ZR'];

    public static function of(string $tag, string $sef = ''): string
    {
        $key = self::key($tag);
        $row = self::TABLE[$key] ?? null;

        if ($row !== null) {
            return $row['bySef'][strtolower(trim($sef))] ?? $row['default'];
        }

        return self::canonical($key);
    }

    public static function canonicalCode(string $code): string
    {
        return self::canonical(self::key($code));
    }

    public static function key(string $tag): string
    {
        return strtolower(str_replace('_', '-', trim($tag)));
    }

    private static function canonical(string $key): string
    {
        if (preg_match('~^([a-z]{2})(?:-([a-z]{4}))?(?:-([a-z]{2}))?$~', $key, $part) !== 1) {
            return '';
        }

        $region = strtoupper($part[3] ?? '');

        if (\in_array($region, self::WITHDRAWN_REGIONS, true)) {
            return '';
        }

        return $part[1]
            . (($part[2] ?? '') !== '' ? '-' . ucfirst($part[2]) : '')
            . ($region !== '' ? '-' . $region : '');
    }
}
