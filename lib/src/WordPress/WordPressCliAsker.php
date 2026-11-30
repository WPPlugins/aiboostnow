<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Task\AskerPort;
use AiBoost\V1\Core\Task\Right;

defined('ABSPATH') or die;

final class WordPressCliAsker implements AskerPort
{
    public const NAME = 'WP-CLI';

    public function id(): int
    {
        return 0;
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function may(Right $right): bool
    {
        return true;
    }

    public function mayEdit(string $kind, int $id): bool
    {
        return true;
    }
}
