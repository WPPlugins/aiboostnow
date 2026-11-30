<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

final class SocialOverrides
{
    public function __construct(
        public readonly int $articleId,
        public readonly string $title = '',
        public readonly string $description = '',
        public readonly string $image = '',
        public readonly string $type = '',
        public readonly string $video = '',
        public readonly string $twitterCard = '',
    ) {
    }

    public function isEmpty(): bool
    {
        return trim($this->title) === ''
            && trim($this->description) === ''
            && trim($this->image) === ''
            && trim($this->type) === ''
            && trim($this->video) === ''
            && trim($this->twitterCard) === '';
    }
}
