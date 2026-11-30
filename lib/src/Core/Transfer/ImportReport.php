<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Settings\KeysThisBuildDoesNotKnow;
use AiBoost\V1\Core\Task\GuardedKeys;
use AiBoost\V1\Core\Task\TaskFields;

defined('ABSPATH') or die;

/**
 * @phpstan-import-type Diff from ConfigDiff
 * @phpstan-import-type HeldDiff from ConfigDiff
 */
final class ImportReport
{
    public const LIST_CAP = 200;

    public const LEFT_OUT = 'COM_AIBOOST_IMPORT_LEFT_OUT';

    public static function mode(TaskFields $posted): string
    {
        $mode = $posted->cmd('mode', ConfigDiff::MODE_REPLACE);

        return ConfigDiff::isMode($mode) ? $mode : ConfigDiff::MODE_REPLACE;
    }

    /**
     * @phpstan-param Diff $diff
     * @phpstan-param \Closure():bool $holdOpens
     * @phpstan-return HeldDiff
     */
    public static function heldBack(array $diff, \Closure $holdOpens): array
    {
        return ConfigDiff::holdBack($diff, Hold::heldBack(ConfigDiff::alters($diff), [], $holdOpens));
    }

    /**
     * @phpstan-param HeldDiff $diff
     * @phpstan-param array<string,mixed> $previews
     * @phpstan-return array<string,mixed>
     */
    public static function of(ConfigPlan $plan, array $diff, array $previews, string $mode, string $thisVersion): array
    {
        return [
            'mode'   => $mode,
            'meta'   => [
                'exportedAt'   => $plan->meta['exportedAt'] ?? '',
                'version'      => $plan->meta['version'] ?? '',
                'thisVersion'  => $thisVersion,
            ],
            'counts' => [
                'inFile'    => \count($plan->settings) + \count($plan->unknownKeys) + \count($plan->retiredKeys),
                'new'       => \count($diff['new']),
                'changed'   => \count($diff['changed']),
                'unchanged' => \count($diff['unchanged']),
                'kept'      => \count($diff['kept']),
                'untouched' => \count($diff['untouched']),
                'ignored'   => \count($plan->unknownKeys),
                'refused'   => \count($diff['refused']),
                'adjusted'  => \count($diff['adjusted']),
                'retired'   => \count($plan->retiredKeys),
                'heldBack'  => \count($diff['heldBack']),
                'requested' => \count($diff['write']),
            ],
        ] + $previews + [
            'touchesCode' => GuardedKeys::touchedBy(ConfigDiff::alters($diff)),
            'new'       => $diff['new'],
            'changed'   => $diff['changed'],
            'kept'      => $diff['kept'],
            'refused'   => $diff['refused'],
            'adjusted'  => $diff['adjusted'],
            'retired'   => $plan->retiredRows(),
            'heldBack'  => $diff['heldBack'],
            'untouched' => \array_slice($diff['untouched'], 0, self::LIST_CAP),
            'ignored'   => \array_slice($plan->unknownKeys, 0, self::LIST_CAP),
        ] + self::leftOut($plan) + self::otherCms($plan);
    }

    /** @phpstan-return array{}|array{otherCms:array{from:string,fromName:string,rows:list<array{key:string,reason:string,item:string,count:int}>}} */
    public static function otherCms(ConfigPlan $plan): array
    {
        if ($plan->otherCms === null) {
            return [];
        }
        return ['otherCms' => ['from' => (string) ($plan->meta['cms'] ?? ''), 'fromName' => (string) ($plan->meta['cmsName'] ?? ''), 'rows' => $plan->otherCms]];
    }

    /** @phpstan-return array{}|array{leftOut:array{count:int,sentenceKey:string}} */
    private static function leftOut(ConfigPlan $plan): array
    {
        $count = \count(array_filter($plan->unknownKeys, static fn (string $key): bool => KeysThisBuildDoesNotKnow::holds($key)));

        return $count === 0 ? [] : ['leftOut' => ['count' => $count, 'sentenceKey' => self::LEFT_OUT]];
    }
}
