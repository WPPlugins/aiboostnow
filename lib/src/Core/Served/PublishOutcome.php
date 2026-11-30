<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class PublishOutcome
{
    public const PUBLISHED = 'published';

    public const UNCHANGED = 'unchanged';

    public const REMOVED = 'removed';

    public const NOTHING = 'nothing';

    public const NOT_WRITABLE = 'not_writable';

    public const UNREADABLE = 'unreadable';

    public const FAILED = 'failed';

    private function __construct(
        public readonly string $state,
        public readonly string $file,
        public readonly string $detail = ''
    ) {
    }

    public static function of(string $state, string $file, string $detail = ''): self
    {
        return new self($state, $file, $detail);
    }

    public function changedTheFile(): bool
    {
        return $this->state === self::PUBLISHED || $this->state === self::REMOVED;
    }

    public function isSettled(): bool
    {
        return \in_array(
            $this->state,
            [self::PUBLISHED, self::UNCHANGED, self::REMOVED, self::NOTHING],
            true
        );
    }
}
