<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

use AiBoost\V1\Core\Cms\ApplicationPort;

defined('ABSPATH') or die;

final class Dock
{
    /**
     * @phpstan-param array<string,string> $options
     * @phpstan-param array<class-string,\Closure():object> $host
     */
    public function __construct(
        private readonly ExtensionSlots $slots,
        private readonly string $source,
        private readonly ApplicationPort $application,
        private readonly array $options = [],
        private readonly array $host = []
    ) {
    }

    public function fill(string $slot, object $binding): bool
    {
        return $this->slots->fill($slot, $binding, $this->source);
    }

    public function append(string $slot, object $binding): void
    {
        $this->slots->append($slot, $binding, $this->source);
    }

    /**
     * @phpstan-template T of object
     * @phpstan-param class-string<T> $port
     * @phpstan-return array<string,T>
     */
    public function ports(string $port): array
    {
        return $this->slots->ports($port);
    }

    public function application(): ApplicationPort
    {
        return $this->application;
    }

    public function option(string $key): string
    {
        return $this->options[$key] ?? '';
    }

    /** @phpstan-return array<string,string> */
    public function options(): array
    {
        return $this->options;
    }

    /**
     * @phpstan-template T of object
     * @phpstan-param class-string<T> $port
     * @phpstan-return (\Closure():T)|null
     */
    public function host(string $port): ?\Closure
    {
        return $this->host[$port] ?? null;
    }

    /**
     * @phpstan-template T of object
     * @phpstan-param class-string<T> $port
     * @phpstan-return T|null
     */
    public function hosted(string $port): ?object
    {
        $make = $this->host($port);

        return $make === null ? null : $make();
    }
}
