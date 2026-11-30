<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

defined('ABSPATH') or die;

final class MarkdownSelectors
{
    /**
     * @phpstan-param list<string> $mainIds
     * @phpstan-param list<string> $mainClasses
     * @phpstan-param list<string> $stripIds
     * @phpstan-param list<string> $stripClassPrefixes
     */
    public function __construct(
        public readonly array $mainIds = [],
        public readonly array $mainClasses = [],
        public readonly array $stripIds = [],
        public readonly array $stripClassPrefixes = []
    ) {
    }
}
