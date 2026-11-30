<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

final class HostWriters
{
    /**
     * @phpstan-param array<string,list<array{element:string,nameKey:string}>> $writers
     * @phpstan-param array<string,list<array{pattern:string,nameKey:string,source:string}>> $marks
     */
    public function __construct(
        public readonly array $writers = [],
        public readonly array $marks = []
    ) {
    }
}
