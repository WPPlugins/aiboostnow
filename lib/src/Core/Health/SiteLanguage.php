<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

final class SiteLanguage
{
    private function __construct(
        public readonly string $tag,
        private readonly ContentLanguages $published
    ) {
    }

    public static function of(string $tag, ContentLanguages $published): self
    {
        $tag = trim($tag);

        return $tag === '' ? self::unreadable() : new self($tag, $published);
    }

    public static function unreadable(): self
    {
        return new self('', ContentLanguages::unknown());
    }

    public function isKnown(): bool
    {
        return $this->tag !== '';
    }

    public function countIsKnown(): bool
    {
        return $this->published->isKnown();
    }

    public function isSingleLanguage(): bool
    {
        return $this->published->isKnown() && $this->published->count() === 1;
    }
}
