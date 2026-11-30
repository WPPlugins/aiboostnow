<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

interface SetAsideFilesPort
{
    public function isFile(string $name): bool;

    /** @phpstan-return list<string>|null the names in the site's root that FileSetAside::mayBeNamed() allows, or null when the root cannot be listed */
    public function names(): ?array;

    public function rename(string $from, string $to): bool;
}
