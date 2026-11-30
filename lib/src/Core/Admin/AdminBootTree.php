<?php

/**
 * @package     AiBoost\V1\Core\Admin
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Admin;

defined('ABSPATH') or die;

interface AdminBootTree
{
    /** @phpstan-return array<string,mixed> the per-request sections the tree adds to the admin's boot now, each named in AdminBootstrap::SECTION_SIDES; none while it has nothing to say */
    public function adminBoot(): array;
}
