<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Served\CachedPagesPort;

defined('ABSPATH') or die;

final class WordPressCachedPages implements CachedPagesPort
{
    public const LOG_SOURCE = 'page-cache';

    private const PURGE_ACTIONS = [
        'LiteSpeed Cache' => 'litespeed_purge_all',
    ];

    public function forget(): void
    {
        $failed = [];
        foreach (self::purges() as $plugin => $purge) {
            try {
                $purge();
            } catch (\Throwable $e) {
                $failed[] = new \RuntimeException($plugin . ' could not purge its cache: ' . $e->getMessage(), 0, $e);
            }
        }
        if ($failed !== []) {
            throw new \RuntimeException(esc_html(implode('; ', array_map(static fn (\Throwable $e): string => $e->getMessage(), $failed))));
        }
    }

    /** @phpstan-return array<string,\Closure():void> the purge of each caching plugin that is active and still offers its interface */
    private static function purges(): array
    {
        $purges = [];
        foreach (self::purgeFunctions() as $plugin => $function) {
            if (\function_exists($function)) {
                $purges[$plugin] = static function () use ($function): void {
                    $function();
                };
            }
        }
        foreach (self::PURGE_ACTIONS as $plugin => $action) {
            if (has_action($action) !== false) {
                $purges[$plugin] = static function () use ($action): void {
                    do_action($action);
                };
            }
        }

        return $purges;
    }

    /** @phpstan-return array<string,string> plugin => the function it documents for purging everything, defined only while it is active */
    private static function purgeFunctions(): array
    {
        return [
            'WP Rocket'      => 'rocket_clean_domain',
            'W3 Total Cache' => 'w3tc_flush_all',
            'WP Super Cache' => 'wp_cache_clear_cache',
        ];
    }
}
