<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

final class ContentLanguages
{
    private function __construct(
        private readonly int $published,
        private readonly bool $known,
        public readonly string $reason = ''
    ) {
    }

    public static function counted(int $published): self
    {
        return $published >= 1
            ? new self($published, true)
            : self::unknown('none-published');
    }

    public static function unknown(string $reason = ''): self
    {
        return new self(0, false, $reason);
    }

    public function isKnown(): bool
    {
        return $this->known;
    }

    public function count(): int
    {
        return $this->published;
    }
}
