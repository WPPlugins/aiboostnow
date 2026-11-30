<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

interface SaidAsIsTree
{
    /** @phpstan-return list<string> the message keys of the tree's rows that `EitherOr` leaves as they are */
    public function saidAsIs(): array;
}
