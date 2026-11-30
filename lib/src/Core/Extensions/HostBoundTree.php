<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

use AiBoost\V1\Core\Host\HostTrait;

defined('ABSPATH') or die;

interface HostBoundTree
{
    public function hostTrait(): HostTrait;
}
