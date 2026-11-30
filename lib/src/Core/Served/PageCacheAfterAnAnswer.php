<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class PageCacheAfterAnAnswer
{
    /** @phpstan-param \Closure(\Throwable):void $onFailure */
    public function __construct(
        private readonly CachedPagesPort $cachedPages,
        private readonly \Closure $onFailure
    ) {
    }

    /** @phpstan-param array<string,mixed> $answer */
    public function settle(string $method, array $answer): void
    {
        if (strtoupper($method) === 'POST' && ($answer['ok'] ?? false) === true) {
            try {
                $this->cachedPages->forget();
            } catch (\Throwable $e) {
                ($this->onFailure)($e);
            }
        }
    }
}
