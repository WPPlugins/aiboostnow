<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Cms\EntityFacts;
use AiBoost\V1\Core\Cms\SocialOverrides;

defined('ABSPATH') or die;

interface WordPressSharedValues
{
    public function socialOverrides(int $articleId): SocialOverrides;

    public function entityOverrides(string $kind, int $id): EntityFacts;
}
