<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Served\PublishOutcome;
use AiBoost\V1\Core\Served\RobotsFaultLog;
use AiBoost\V1\Core\Served\RobotsPublisher;
use AiBoost\V1\Core\Served\RobotsTxt;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressRobotsFaultMarker;

defined('ABSPATH') or die;

$withdrawnThisRequest = new \WeakMap();

$publisher = static fn (WordPressContainer $container): RobotsPublisher => $container->robotsPublisher();

$settled = static function (WordPressContainer $container, \Closure $outcome): void {
    try {
        $read     = $container->settings();
        $settings = $read->isUnreadable() ? [] : $read->settings();
        RobotsFaultLog::record($outcome(), $settings, $container->errorLog(), time(), new WordPressRobotsFaultMarker());
    } catch (\Throwable $fault) {
        $container->recordFault(RobotsTxt::NAME, $fault);
    }
};

return new Organ(
    name: 'robots',
    hooks: static function (WordPressContainer $container) use ($publisher, $settled, $withdrawnThisRequest): void {
        add_filter('robots_txt', static function (mixed $output) use ($container, $publisher): mixed {
            try {
                $read = $container->settings();

                return \is_string($output) && !$read->isUnreadable() ? $publisher($container)->onto($output, $read->settings()) : $output;
            } catch (\Throwable) {
                return $output;
            }
        }, PHP_INT_MAX, 1);

        add_action('shutdown', static function () use ($container, $publisher, $settled, $withdrawnThisRequest): void {
            if (isset($withdrawnThisRequest[$container]) || !$container->siteFiles()->exists(RobotsTxt::NAME)) {
                return;
            }
            $settled($container, static fn (): PublishOutcome => $container->settings()->isUnreadable()
                ? PublishOutcome::of(PublishOutcome::NOTHING, RobotsTxt::NAME, 'the settings could not be read')
                : $publisher($container)->publish($container->settings()->settings()));
        });
    },
    deactivate: static function (WordPressContainer $container) use ($publisher, $settled, $withdrawnThisRequest): void {
        $withdrawnThisRequest[$container] = true;
        $settled($container, static fn (): PublishOutcome => $publisher($container)->withdrawEverything());
    },
    uninstall: static function (WordPressContainer $container) use ($publisher): void {
        try {
            $publisher($container)->withdrawEverything();
        } catch (\Throwable) {
        }
        (new WordPressRobotsFaultMarker())->clear();
    },
);
