<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

final class LinkedPage
{
    public function __construct(
        public readonly PageType $type,
        public readonly PageGroup $group,
        public readonly string $servedBy,
    ) {
    }
}
