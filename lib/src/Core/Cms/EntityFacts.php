<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

final class EntityFacts
{
    public const KIND_CATEGORY = 'category';
    public const KIND_TAG      = 'tag';
    public const KIND_CONTACT  = 'contact';

    /** @return list<string> */
    public static function kinds(): array
    {
        return [self::KIND_CATEGORY, self::KIND_TAG, self::KIND_CONTACT];
    }

    public function __construct(
        public readonly string $kind,
        public readonly int $id,
        public readonly string $title = '',
        public readonly string $description = '',
        public readonly string $imageUrl = '',
    ) {
    }

    public function isEmpty(): bool
    {
        return trim($this->title) === ''
            && trim($this->description) === ''
            && trim($this->imageUrl) === '';
    }
}
