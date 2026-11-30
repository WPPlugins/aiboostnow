<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

final class ExtensionFinding
{
    /** @phpstan-param array<string,string> $params */
    public function __construct(
        public readonly string $id,
        public readonly string $titleKey,
        public readonly string $messageKey,
        public readonly array $params = [],
        public readonly string $optionsLabelKey = ''
    ) {
    }
}
