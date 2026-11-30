<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

final class PageFacts
{
    public const ARCHIVE_AUTHOR = 'author';

    public const ARCHIVE_DATE = 'date';

    public function __construct(
        public readonly PageType $type,
        public readonly string $entityKind = '',
        public readonly int $entityId = 0,
        public readonly bool $listsOtherItems = false,
        public readonly bool $listsCategories = false,
        public readonly string $archive = '',
        public readonly bool $behindPassword = false,
    ) {
    }
}
