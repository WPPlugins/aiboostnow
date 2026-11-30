<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

final class Severity
{
    public const ERROR    = 'error';
    public const INFO     = 'info';
    public const RESOLVED = 'resolved';

    private const ALL = [self::ERROR, self::INFO, self::RESOLVED];

    /** @return string[] the vocabulary, in the order the screen offers it */
    public static function all(): array
    {
        return self::ALL;
    }

    public static function isKnown(string $severity): bool
    {
        return \in_array($severity, self::ALL, true);
    }

    /**
     * @param  string[] $wanted
     * @return string[]
     */
    public static function keepKnown(array $wanted): array
    {
        $out = [];
        foreach ($wanted as $one) {
            $one = strtolower(trim((string) $one));
            if (self::isKnown($one) && !\in_array($one, $out, true)) {
                $out[] = $one;
            }
        }

        return $out;
    }
}
