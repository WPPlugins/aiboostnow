<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

interface EntityContentPort
{
    /**
     * @param string $kind one of {@see EntityFacts::kinds()}; anything else is NULL
     */
    public function entityFacts(string $kind, int $id): ?EntityFacts;

    public function entityOverrides(string $kind, int $id): ?EntityFacts;
}
