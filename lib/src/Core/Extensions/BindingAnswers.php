<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

final class BindingAnswers
{
    /**
     * @phpstan-template T of object
     * @phpstan-template A
     * @phpstan-param iterable<mixed> $bindings
     * @phpstan-param class-string<T> $port
     * @phpstan-param \Closure(T):A $ask
     * @phpstan-return \Generator<int,A>
     */
    public static function skippingThoseThatThrow(iterable $bindings, string $port, \Closure $ask): \Generator
    {
        foreach ($bindings as $binding) {
            if (!$binding instanceof $port) {
                continue;
            }

            try {
                $answer = $ask($binding);
            } catch (\Throwable) {
                continue;
            }

            yield $answer;
        }
    }
}
