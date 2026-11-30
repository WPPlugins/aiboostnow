<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

final class ClaimedAddresses
{
    /**
     * @phpstan-template T of AnswersAnAddress
     * @phpstan-param iterable<T> $ports
     * @phpstan-return \Generator<int,array{0:T,1:ClaimedAddress}>
     */
    public static function of(iterable $ports, string $path): \Generator
    {
        foreach ($ports as $port) {
            $claim = $port->answers($path);
            if ($claim !== null) {
                yield [$port, $claim];
            }
        }
    }

    /** @phpstan-param iterable<AnswersAnAddress> $ports */
    public static function anyOf(iterable $ports, string $path): bool
    {
        return self::of($ports, $path)->valid();
    }
}
