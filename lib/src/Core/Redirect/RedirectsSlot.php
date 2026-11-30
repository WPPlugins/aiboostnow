<?php

/**
 * @package     AiBoost\V1\Core\Redirect
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Redirect;

use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

final class RedirectsSlot
{
    public function __construct(private readonly ExtensionSlots $slots)
    {
    }

    /**
     * @phpstan-param array<string,mixed> $server
     * @phpstan-return array{location:string,code:int}|null
     */
    public function redirectFor(array $server, string $path, string $full, string $pathQuery): ?array
    {
        foreach ($this->slots->ports(RedirectsPort::class) as $port) {
            $answer = $port->redirectFor($server, $path, $full, $pathQuery);
            if ($answer !== null) {
                return $answer;
            }
        }

        return null;
    }

    /** @phpstan-param array<string,mixed> $server */
    public function recordNotFound(array $server, string $address): void
    {
        foreach ($this->slots->ports(RedirectsPort::class) as $port) {
            $port->recordNotFound($server, $address);
        }
    }
}
