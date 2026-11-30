<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

final class ExtensionDescriptor
{
    /**
     * @phpstan-param list<string> $options the extension's own setting keys, besides its switch
     * @phpstan-param class-string<Extension> $dock
     * @phpstan-param array<string,string> $endpoints what it does => the admin task that does it
     * @phpstan-param list<string> $reasons
     * @phpstan-param list<string> $reads the tasks of $endpoints that only read
     * @phpstan-param array<string,string> $helpTopics help topic => the language key that heads it
     */
    public function __construct(
        public readonly string $id,
        public readonly string $setting,
        public readonly string $nameKey,
        public readonly array $options,
        public readonly string $dock,
        public readonly array $endpoints = [],
        public readonly array $reasons = [],
        public readonly array $reads = [],
        public readonly array $helpTopics = []
    ) {
    }
}
