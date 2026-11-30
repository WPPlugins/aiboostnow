<?php

/**
 * @package     AiBoost\V1\Core\Box2
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box2;

use AiBoost\V1\Core\Text\DataValue;

defined('ABSPATH') or die;

final class ShareObject
{
    /** @phpstan-param list<array{0:string,1:DataValue}> $tags each OpenGraph property of the type, in the order it is printed */
    public function __construct(
        public readonly string $type,
        public readonly array $tags = [],
    ) {
    }
}
