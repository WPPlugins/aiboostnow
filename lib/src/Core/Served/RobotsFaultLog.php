<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

use AiBoost\V1\Core\Log\ErrorLogPort;
use AiBoost\V1\Core\Log\LogEntry;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Log\Severity;

defined('ABSPATH') or die;

final class RobotsFaultLog
{
    public const SOURCE = 'frontend:robots.txt';

    public const QUIET_SECONDS = 86400;

    /** @phpstan-param array<string,mixed> $settings */
    public static function record(
        PublishOutcome $outcome,
        array $settings,
        ErrorLogPort $log,
        int $now,
        RobotsFaultMarkerPort $marker
    ): void {
        if (!LogPolicy::enabled($settings)) {
            return;
        }

        $fault = !$outcome->isSettled();

        if (!$fault && !$outcome->changedTheFile() && !$marker->isSet()) {
            return;
        }

        try {
            $newest = $log->newestOf(self::SOURCE);
        } catch (\Throwable) {
            return;
        }

        $red = $newest !== null && $newest['severity'] === Severity::ERROR;

        if ($fault) {
            if ($red && $now - $newest['at'] < self::QUIET_SECONDS) {
                if (!$marker->isSet()) {
                    $marker->set();
                }

                return;
            }

            $log->write(LogEntry::of(
                Severity::ERROR,
                'AI Boost could not write robots.txt: ' . $outcome->detail,
                [],
                self::SOURCE
            ));
            $marker->set();

            return;
        }

        if ($red) {
            $log->write(LogEntry::of(Severity::RESOLVED, 'robots.txt is right again.', [], self::SOURCE));
        }
        $marker->clear();
    }
}
