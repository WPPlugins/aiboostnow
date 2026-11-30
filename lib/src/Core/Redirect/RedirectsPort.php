<?php

/**
 * @package     AiBoost\V1\Core\Redirect
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Redirect;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

#[ExtensionSlot('redirects', ExtensionSlots::APPEND)]
interface RedirectsPort
{
    /**
     * @phpstan-param array<string,mixed> $server
     * @phpstan-return array{location:string,code:int}|null
     */
    public function redirectFor(array $server, string $path, string $full, string $pathQuery): ?array;

    /** @phpstan-param array<string,mixed> $server */
    public function recordNotFound(array $server, string $address): void;
}
