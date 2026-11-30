<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

interface ExtensionTree extends DockedTree
{
    public function id(): string;

    public function nameKey(): string;

    /** @phpstan-return array<string,string> */
    public function endpoints(): array;

    /** @phpstan-return list<string> the admin tasks of endpoints() that only read */
    public function tasksThatOnlyRead(): array;

    /** @phpstan-return array<string,string> help topic => the language key that heads it */
    public function helpTopics(): array;

    /** @phpstan-return list<string> */
    public function suggestedBecause(): array;
}
