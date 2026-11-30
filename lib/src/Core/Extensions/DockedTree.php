<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

interface DockedTree extends Extension
{
    public function group(): string;

    /** @phpstan-return string */
    public function follows(): string;

    /** @phpstan-return array<string,string> */
    public function offValues(): array;

    /** @phpstan-return list<string> */
    public function settings(): array;

    /** @phpstan-return list<array<string,mixed>> */
    public function slice(): array;
}
