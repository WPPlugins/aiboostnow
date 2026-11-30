<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Manifest;

defined('ABSPATH') or die;

interface DisplacementTree
{
    /** @phpstan-return array<string,list<string>> */
    public function displacements(): array;
}
