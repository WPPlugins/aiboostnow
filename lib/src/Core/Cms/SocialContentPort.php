<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

interface SocialContentPort extends ContentPort
{
    public function socialOverrides(int $articleId): ?SocialOverrides;

    /**
     * @return array<int,string> tag id => title
     */
    public function articleTags(int $articleId): array;
}
