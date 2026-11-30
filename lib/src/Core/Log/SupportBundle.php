<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

final class SupportBundle
{
    public const FORMAT = 'aiboost-support-bundle-v1';

    public const EVENTS = 100;

    public const NO_HEALTH_RUN = 'No Site Health run is stored. Run Site Health, then download the support bundle again.';

    private const HEALTH_FIELD_NAMES = [
        'titleKey'   => 'title',
        'messageKey' => 'message',
        'verdictKey' => 'verdictLabel',
        'writersKey' => 'writers',
        'labelKey'   => 'label',
    ];

    /**
     * @param  array<string,mixed>            $stored      the settings row exactly as stored
     * @param  array<string,mixed>            $environment PHP / host CMS / AI Boost versions and server info
     * @param  array<int,array<string,mixed>> $plugins     the installed `aiboost_*` plugins and their state
     * @param  array<string,mixed>            $log         the error-log summary, as the screen shows it
     * @param  string                         $generatedAt ISO-8601, from the site
     * @return array<string,mixed>
     */
    public static function build(
        array $stored,
        array $environment,
        array $plugins,
        array $log,
        array $events,
        ?array $healthLastRun,
        string $generatedAt
    ): array {
        $ownerCode = array_merge([], ...array_map(static fn (SupportBundleTree $tree): array => $tree->ownerCode(), BuiltTrees::answering(SupportBundleTree::class)));
        $settings  = [];
        foreach (Registry::keys() as $key) {
            if (!\array_key_exists($key, $stored)) {
                continue;
            }

            if (\in_array($key, $ownerCode, true)) {
                $length              = \strlen((string) $stored[$key]);
                $settings[$key]      = $length > 0
                    ? sprintf('[%d characters, not included — see the Support Bundle note]', $length)
                    : '';
                continue;
            }

            $settings[$key] = $stored[$key];
        }

        return SecretScrubber::scrub([
            'meta' => [
                'format'       => self::FORMAT,
                'generated_at' => $generatedAt,
            ],
            'environment'   => $environment,
            'plugins'       => $plugins,
            'log'           => $log,
            'events'        => array_values(\array_slice($events, 0, self::EVENTS)),
            'healthLastRun' => $healthLastRun === null ? self::NO_HEALTH_RUN : [
                'ranAt' => $healthLastRun['ranAt'],
                'rows'  => self::renameHealthFields($healthLastRun['rows']),
            ],
            'settings'      => $settings,
        ]);
    }

    private static function renameHealthFields(array $value): array
    {
        $out = [];
        foreach ($value as $name => $field) {
            $out[self::HEALTH_FIELD_NAMES[$name] ?? $name] = \is_array($field) ? self::renameHealthFields($field) : $field;
        }

        return $out;
    }
}
