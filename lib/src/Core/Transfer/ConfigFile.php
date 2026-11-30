<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Manifest\RetiredSettingKeys;
use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Extensions\HostBoundTree;
use AiBoost\V1\Core\Manifest\Field;
use AiBoost\V1\Core\Settings\SettingsDefaults;

defined('ABSPATH') or die;

final class ConfigFile
{
    public const FORMAT = '2';

    public const PRODUCT = 'pkg_aiboost';

    public const MAX_BYTES = 5242880;

    public const SETTINGS = 'all_settings';

    public const SECTIONS = 'extensions';

    public const PICKS = 'picks';

    public const HOST_BOUND = 'host_bound';


    /**
     * @param array<string,mixed> $stored         the settings row exactly as stored, no defaults filled
     * @param string              $exportedAt     ISO-8601, from the site
     * @param string              $productVersion the exporting site's AI Boost version
     * @return array<string,mixed>
     */
    public static function build(array $stored, string $exportedAt, string $productVersion, array $groups = [], array $sections = [], string $cms = '', array $picks = []): array
    {
        $unwritten = (new SettingsDefaults())->map();
        $hostBound = self::hostBound();
        $settings  = [];

        foreach (self::keys() as $key) {
            $settings[$key] = \array_key_exists($key, $stored) ? $stored[$key] : ($unwritten[$key] ?? '');
        }

        $file = [
            'meta' => [
                'format'      => self::FORMAT,
                'plugin'      => self::PRODUCT,
                'exported_at' => $exportedAt,
                'version'     => $productVersion,
            ] + ($cms === '' ? [] : ['cms' => $cms]) + ($hostBound === [] ? [] : [self::HOST_BOUND => $hostBound]),
            self::SETTINGS => $settings,
        ] + ($picks === [] ? [] : [self::PICKS => $picks]) + $groups;

        return $sections === [] ? $file : $file + [self::SECTIONS => $sections];
    }

    /** @phpstan-return list<string> */
    private static function hostBound(): array
    {
        $keys = [];
        foreach (BuiltTrees::all() as $tree) {
            if (!$tree instanceof HostBoundTree) {
                continue;
            }
            foreach ($tree->slice() as $raw) {
                if (isset($raw['key']) && \is_string($raw['key'])) {
                    $keys[] = $raw['key'];
                }
            }
        }

        return $keys;
    }

    /** @phpstan-return list<string> */
    private static function keys(): array
    {
        return Registry::keys();
    }

    public static function read(string $json, ?ExtensionSlots $groups = null): ConfigPlan
    {
        if (trim($json) === '') {
            return ConfigPlan::refused(ConfigPlan::REFUSED_FILE);
        }

        if (\strlen($json) > self::MAX_BYTES) {
            return ConfigPlan::refused(ConfigPlan::REFUSED_LARGE);
        }

        $data = json_decode($json, true);
        if (!\is_array($data)) {
            return ConfigPlan::refused(ConfigPlan::REFUSED_NOT_JSON);
        }

        $meta = isset($data['meta']) && \is_array($data['meta']) ? $data['meta'] : [];
        if (self::scalarString($meta['plugin'] ?? '') !== self::PRODUCT) {
            return ConfigPlan::refused(ConfigPlan::REFUSED_FOREIGN);
        }

        $format = self::scalarString($meta['format'] ?? '');
        if ($format !== '' && version_compare($format, self::FORMAT, '>')) {
            return ConfigPlan::refused(ConfigPlan::REFUSED_NEWER);
        }

        $raw = $data[self::SETTINGS] ?? $data['settings'] ?? $data['params'] ?? null;

        if (!\is_array($raw) || ($raw !== [] && array_is_list($raw))) {
            return ConfigPlan::refused(ConfigPlan::REFUSED_FOREIGN);
        }

        $settings = [];
        $unknown  = [];
        $retired  = [];

        foreach ($raw as $key => $value) {
            $key = (string) $key;

            $field = Registry::find($key);
            if ($field === null) {
                $retiredIn = RetiredSettingKeys::retiredIn($key);
                if ($retiredIn !== null) {
                    $retired[$key] = $retiredIn;
                } else {
                    $unknown[] = $key;
                }
                continue;
            }

            $normalised = self::normalise($value, $field);
            if ($normalised === null) {
                $unknown[] = $key;
                continue;
            }

            $settings[$key] = $normalised;
        }

        $groupSections = [];
        $taken         = 0;
        foreach ($groups?->ports(BackupSectionPort::class) ?? [] as $id => $port) {
            $groupSections[$id] = \is_array($data[$id] ?? null) ? $data[$id] : [];
            $taken += $port->takes($groupSections[$id]);
        }

        if ($settings === [] && $taken === 0) {
            return ConfigPlan::refused(ConfigPlan::REFUSED_NOTHING);
        }

        return ConfigPlan::accepted($settings, $unknown, [
            'format'     => $format,
            'exportedAt' => self::scalarString($meta['exported_at'] ?? ''),
            'version'    => self::scalarString($meta['version'] ?? ''),
            'cms'        => strtolower(self::scalarString($meta['cms'] ?? '')),
            'hostBound'  => implode(',', array_filter(\is_array($meta[self::HOST_BOUND] ?? null) ? array_map(self::scalarString(...), $meta[self::HOST_BOUND]) : [], static fn (string $key): bool => $key !== '' && !str_contains($key, ','))),
        ], $groupSections, self::sections($data[self::SECTIONS] ?? null), $retired, self::picks($data[self::PICKS] ?? null));
    }

    /** @phpstan-return array<string,array<string,string>> picker key => id => slug, whatever of it the file says plainly */
    private static function picks(mixed $listed): array
    {
        $picks = [];
        foreach (\is_array($listed) ? $listed : [] as $key => $items) {
            foreach (\is_array($items) ? $items : [] as $id => $slug) {
                $slug = self::scalarString($slug);
                if ($slug !== '') {
                    $picks[(string) $key][(string) $id] = $slug;
                }
            }
        }

        return $picks;
    }

    /** @phpstan-return array<string,array<mixed>> */
    private static function sections(mixed $listed): array
    {
        if (!\is_array($listed) || array_is_list($listed)) {
            return [];
        }

        $sections = [];
        foreach ($listed as $id => $section) {
            if (\is_array($section) && trim((string) $id) !== '') {
                $sections[(string) $id] = $section;
            }
        }

        return $sections;
    }

    private static function normalise(mixed $value, Field $field): ?string
    {
        if ($value === null) {
            return '';
        }

        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (\is_scalar($value)) {
            return (string) $value;
        }

        if (\is_array($value)) {
            if ($field->type === 'picker' || $field->type === 'media') {
                $parts = [];
                foreach ($value as $item) {
                    if (\is_scalar($item) && trim((string) $item) !== '') {
                        $parts[] = trim((string) $item);
                    }
                }

                return implode(',', $parts);
            }

            $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            return $encoded === false ? null : $encoded;
        }

        return null;
    }

    public static function scalarString(mixed $value): string
    {
        return \is_scalar($value) ? trim((string) $value) : '';
    }
}
