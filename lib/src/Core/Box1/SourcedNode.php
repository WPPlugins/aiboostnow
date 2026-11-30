<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

defined('ABSPATH') or die;

final class SourcedNode
{
    public function __construct(
        public readonly SchemaNode $node,
        public readonly string $source
    ) {
    }
}
