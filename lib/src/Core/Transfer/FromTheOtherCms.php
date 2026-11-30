<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Manifest\Field;
use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

/**
 * @phpstan-type LeftOut array{key:string,reason:string,item:string,count:int}
 */
final class FromTheOtherCms
{
    public const SITE = 'site';

    public const HOST = 'host';

    public const SECTION = 'section';

    public const PICK_NONE = 'pick-none';

    public const PICK_MANY = 'pick-many';

    public const PICK_UNNAMED = 'pick-unnamed';

    public const EXTENSION = 'extension';

    public static function sort(ConfigPlan $plan, TransferSite $site, ExtensionSlots $groups, ExtensionSlots $extensions): ConfigPlan
    {
        if ($plan->isRefused()) {
            return $plan;
        }
        $from = ($plan->meta['cms'] ?? '') === '' ? $site->unmarked : (string) $plan->meta['cms'];
        if (!isset($site->cmsNames[$from])) {
            return ConfigPlan::refused(ConfigPlan::REFUSED_FOREIGN);
        }
        if ($from === $site->cms) {
            return $plan;
        }

        $settings = [];
        $leftOut  = [];
        foreach ($plan->settings as $key => $value) {
            $field = Registry::find($key);
            if ($field === null) {
                continue;
            }
            if ($field->portable === true || trim($value) === '') {
                $settings[$key] = $value;
            } elseif ($field->type === 'picker') {
                $kept = self::picked($field, $value, $plan->picks[$key] ?? [], $site->items, $leftOut);
                if ($kept !== '') {
                    $settings[$key] = $kept;
                }
            } else {
                $leftOut[] = self::row($key, self::SITE);
            }
        }

        $unknown   = [];
        $hostBound = array_flip(explode(',', (string) ($plan->meta['hostBound'] ?? '')));
        foreach ($plan->unknownKeys as $key) {
            if (Registry::declaresOnAnyHost($key)) {
                $leftOut[] = self::row($key, self::HOST);
            } elseif (isset($hostBound[$key])) {
                $leftOut[] = self::row($key, self::EXTENSION);
            } else {
                $unknown[] = $key;
            }
        }

        $planGroups = $plan->groups;
        foreach ($groups->ports(BackupSectionPort::class) as $id => $port) {
            if (!$port->portable() && ($planGroups[$id] ?? []) !== []) {
                $planGroups[$id] = [];
                $leftOut[]       = self::row((string) $id, self::SECTION);
            }
        }

        $sections = $plan->sections;
        foreach ($extensions->ports(BackupSectionPort::class) as $id => $port) {
            if (!$port->portable() && isset($sections[$id])) {
                unset($sections[$id]);
                $leftOut[] = self::row((string) $id, self::SECTION);
            }
        }

        return $plan->fromTheOtherCms($settings, $unknown, $planGroups, $sections, $leftOut, ['cms' => $from, 'cmsName' => $site->cmsNames[$from]]);
    }

    /**
     * @phpstan-param array<string,string> $slugs id => slug, as the file names them
     * @phpstan-param list<LeftOut> $leftOut
     * @phpstan-param-out list<LeftOut> $leftOut
     * @phpstan-return string the ids here of the picks kept, comma-separated
     */
    private static function picked(Field $field, string $value, array $slugs, PickedItemsPort $items, array &$leftOut): string
    {
        $ids = array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $id): bool => $id !== ''));

        $named = [];
        foreach ($ids as $id) {
            if (($slugs[$id] ?? '') !== '') {
                $named[$slugs[$id]] = true;
            }
        }
        $carrying = $named === [] ? [] : $items->carrying($field->picks, array_map('strval', array_keys($named)));

        $kept = [];
        foreach ($ids as $id) {
            $slug = $slugs[$id] ?? '';
            if ($slug === '') {
                $leftOut[] = self::row($field->key, self::PICK_UNNAMED, $id);
                continue;
            }
            $here = $carrying[$slug] ?? [];
            if (\count($here) === 1) {
                $kept[(string) $here[0]] = true;
            } elseif ($here === []) {
                $leftOut[] = self::row($field->key, self::PICK_NONE, $slug);
            } else {
                $leftOut[] = self::row($field->key, self::PICK_MANY, $slug, \count($here));
            }
        }

        return implode(',', array_map('strval', array_keys($kept)));
    }

    /** @phpstan-return LeftOut */
    private static function row(string $key, string $reason, string $item = '', int $count = 0): array
    {
        return ['key' => $key, 'reason' => $reason, 'item' => $item, 'count' => $count];
    }
}
