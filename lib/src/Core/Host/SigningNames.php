<?php

/**
 * @package     AiBoost\V1\Core\Host
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Host;

defined('ABSPATH') or die;

final class SigningNames
{
    /** @var list<string> */
    public readonly array $siblings;

    /** @phpstan-param list<string> $siblings */
    public function __construct(
        public readonly string $own,
        array $siblings = [],
    ) {
        $this->siblings = array_values($siblings);
    }
}
