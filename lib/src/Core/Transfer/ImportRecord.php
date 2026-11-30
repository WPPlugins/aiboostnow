<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Settings\SettingsDefaults;

defined('ABSPATH') or die;

/** @phpstan-import-type HeldDiff from ConfigDiff */
final class ImportRecord
{
    public const KEEP = 20;

    /**
     * @phpstan-param HeldDiff $diff
     * @phpstan-param list<string> $written the keys the settings store reports it wrote
     * @phpstan-param array{ranAt:string,userId:int,userName:string,thisVersion:string,mode:string} $run
     * @phpstan-param array<string,mixed> $sectionRecords
     * @phpstan-return array<string,mixed>
     */
    public static function of(ConfigPlan $plan, array $diff, array $written, array $run, array $sectionRecords = []): array
    {
        $wrote    = array_flip($written);
        $defaults = (new SettingsDefaults())->map();
        $replaced = [];
        $unstored = $diff['refused'];

        foreach ($diff['changed'] as $row) {
            if (isset($wrote[$row['key']])) {
                $replaced[] = ['key' => $row['key'], 'before' => $row['current'], 'after' => $row['incoming']];
            } else {
                $unstored[] = $row['key'];
            }
        }

        foreach ($diff['new'] as $key) {
            if (!isset($wrote[$key])) {
                $unstored[] = $key;
                continue;
            }
            $field      = Registry::find($key);
            $before     = (string) ($defaults[$key] ?? '');
            $replaced[] = ['key' => $key, 'before' => $field === null ? $before : $field->coerce($before), 'after' => $diff['write'][$key] ?? ''];
        }

        return [
            'ranAt'          => $run['ranAt'],
            'userId'         => $run['userId'],
            'userName'       => $run['userName'],
            'fileVersion'    => (string) ($plan->meta['version'] ?? ''),
            'exportedAt'     => (string) ($plan->meta['exportedAt'] ?? ''),
            'thisVersion'    => $run['thisVersion'],
            'mode'           => $run['mode'],
            'replaced'       => $replaced,
            'notRecognised'  => array_values($plan->unknownKeys),
            'cannotBeStored' => $unstored,
            'adjusted'       => array_values(array_filter($diff['adjusted'], static fn (array $row): bool => isset($wrote[$row['key']]))),
            'retired'        => $plan->retiredRows(),
            'heldBack'       => $diff['heldBack'],
        ] + ImportReport::otherCms($plan) + $sectionRecords;
    }

    /**
     * @phpstan-param array<string,mixed> $record
     * @phpstan-return array{id:int,ranAt:string,userName:string,fileVersion:string,replaced:int,notIn:int}
     */
    public static function listed(int $id, array $record): array
    {
        return [
            'id'          => $id,
            'ranAt'       => (string) ($record['ranAt'] ?? ''),
            'userName'    => (string) ($record['userName'] ?? ''),
            'fileVersion' => (string) ($record['fileVersion'] ?? ''),
            'replaced'    => \count((array) ($record['replaced'] ?? [])),
            'notIn'       => \count((array) ($record['notRecognised'] ?? [])) + \count((array) ($record['cannotBeStored'] ?? []))
                + \count((array) ($record['adjusted'] ?? [])) + \count((array) ($record['retired'] ?? []))
                + \count((array) ($record['heldBack'] ?? [])) + \count((array) ($record['redirectsNotStored'] ?? []))
                + (int) ($record['redirectsUnreadable'] ?? 0)
                + \count((array) ($record['otherCms']['rows'] ?? [])),
        ];
    }
}
