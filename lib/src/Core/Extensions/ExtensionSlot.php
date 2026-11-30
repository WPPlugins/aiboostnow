<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ExtensionSlot
{
    /** @phpstan-var array<string,?self> */
    private static array $read = [];

    public function __construct(
        public readonly string $name,
        public readonly string $verb
    ) {
    }

    public static function of(string $port): ?self
    {
        if (\array_key_exists($port, self::$read)) {
            return self::$read[$port];
        }
        if (!interface_exists($port) && !class_exists($port)) {
            return self::$read[$port] = null;
        }
        $declared = (new \ReflectionClass($port))->getAttributes(ExtensionSlot::class);

        return self::$read[$port] = $declared === [] ? null : $declared[0]->newInstance();
    }
}
