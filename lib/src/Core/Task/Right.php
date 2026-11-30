<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

defined('ABSPATH') or die;

enum Right
{
    case Manage;

    case SuperUser;

    case Code;

    public function refusal(): string
    {
        return match ($this) {
            self::Manage    => 'forbidden',
            self::SuperUser => 'superuser',
            self::Code      => 'code',
        };
    }
}
