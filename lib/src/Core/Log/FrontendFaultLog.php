<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

final class FrontendFaultLog
{
    public const QUIET_SECONDS = 3600;

    public static function sourceFor(string $place): string
    {
        return LogQuery::FRONTEND_PREFIX . $place;
    }

    /** @phpstan-param array<string,mixed> $settings */
    public static function record(
        string $place,
        \Throwable $fault,
        array $settings,
        ErrorLogPort $log,
        int $now
    ): bool {
        if (!LogPolicy::enabled($settings)) {
            return false;
        }

        $source = self::sourceFor($place);

        try {
            $newest = $log->newestOf($source);
            if ($newest !== null && $now - $newest['at'] < self::QUIET_SECONDS) {
                return false;
            }

            return $log->write(LogEntry::ofThrowable(Severity::ERROR, $fault, [], $source));
        } catch (\Throwable) {
            return false;
        }
    }
}
