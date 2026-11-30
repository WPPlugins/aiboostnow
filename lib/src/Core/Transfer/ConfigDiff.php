<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Settings\SettingsDefaults;

defined('ABSPATH') or die;

/**
 * @phpstan-type Diff array{write:array<string,string>,new:list<string>,changed:list<array{key:string,current:string,incoming:string}>,unchanged:list<string>,kept:list<string>,untouched:list<string>,refused:list<string>,adjusted:list<array{key:string,file:string,stored:string}>}
 * @phpstan-type HeldDiff array{write:array<string,string>,new:list<string>,changed:list<array{key:string,current:string,incoming:string}>,unchanged:list<string>,kept:list<string>,untouched:list<string>,refused:list<string>,adjusted:list<array{key:string,file:string,stored:string}>,heldBack:list<string>}
 */
final class ConfigDiff
{
    public const MODE_REPLACE = 'replace';

    public const MODE_FILL = 'fill';

    public static function isMode(string $mode): bool
    {
        return $mode === self::MODE_REPLACE || $mode === self::MODE_FILL;
    }

    /**
     * @param array<string,mixed> $stored the settings row exactly as stored, no defaults filled
     * @phpstan-return Diff
     */
    public static function classify(ConfigPlan $plan, array $stored, string $mode): array
    {
        $write     = [];
        $new       = [];
        $changed   = [];
        $unchanged = [];
        $kept      = [];
        $refused   = [];
        $adjusted  = [];
        $unwritten = (new SettingsDefaults())->map();

        foreach ($plan->settings as $key => $incoming) {
            $field = Registry::find($key);
            if ($field === null) {
                continue;
            }

            if ($field->refuses($incoming)) {
                $refused[] = $key;
                continue;
            }

            $asWritten = $incoming;
            $incoming  = Hold::keepsAsWritten($field, $incoming) ? $incoming : $field->coerce($incoming);
            if ($incoming !== $asWritten) {
                $adjusted[$key] = ['key' => $key, 'file' => $asWritten, 'stored' => $incoming];
            }

            if (!\array_key_exists($key, $stored)) {
                if ($incoming === $field->coerce($unwritten[$key] ?? '')) {
                    $unchanged[] = $key;
                } else {
                    $new[] = $key;
                }
                $write[$key] = $incoming;
                continue;
            }

            $current = self::asString($stored[$key]);

            if ($current === $incoming) {
                $unchanged[] = $key;
                $write[$key] = $incoming;
                continue;
            }

            if ($mode === self::MODE_FILL) {
                $kept[] = $key;
                continue;
            }

            $changed[]   = ['key' => $key, 'current' => $current, 'incoming' => $incoming];
            $write[$key] = $incoming;
        }

        return [
            'write'          => $write,
            'new'            => $new,
            'changed'        => $changed,
            'unchanged'      => $unchanged,
            'kept'           => $kept,
            'untouched'      => self::untouched($plan),
            'refused'        => $refused,
            'adjusted'       => array_values(array_intersect_key($adjusted, $write)),
        ];
    }

    /**
     * @phpstan-param Diff $diff
     * @phpstan-param list<string> $keys
     * @phpstan-return HeldDiff
     */
    public static function holdBack(array $diff, array $keys): array
    {
        $altered  = array_merge($diff['new'], array_column($diff['changed'], 'key'));
        $heldBack = array_values(array_intersect($altered, $keys));

        $diff['write']   = array_diff_key($diff['write'], array_flip($heldBack));
        $diff['new']     = array_values(array_diff($diff['new'], $heldBack));
        $diff['changed'] = array_values(array_filter(
            $diff['changed'],
            static fn (array $row): bool => !\in_array($row['key'], $heldBack, true)
        ));
        $diff['adjusted'] = array_values(array_filter(
            $diff['adjusted'],
            static fn (array $row): bool => !\in_array($row['key'], $heldBack, true)
        ));
        $diff['heldBack'] = $heldBack;

        return $diff;
    }

    public static function alters(array $diff): array
    {
        $keys = array_merge($diff['new'], array_column($diff['changed'], 'key'));

        return array_intersect_key($diff['write'], array_flip($keys));
    }

    /**
     * @return list<string>
     */
    private static function untouched(ConfigPlan $plan): array
    {
        return array_values(array_filter(
            Registry::keys(),
            static fn (string $key): bool => !\array_key_exists($key, $plan->settings)
        ));
    }

    private static function asString(mixed $value): string
    {
        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value === null) {
            return '';
        }

        if (\is_scalar($value)) {
            return (string) $value;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $encoded === false ? '' : $encoded;
    }
}
