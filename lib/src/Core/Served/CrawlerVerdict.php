<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class CrawlerVerdict
{
    public const SOURCE_MANAGED = 'managed';
    public const SOURCE_OWNER   = 'owner';
    public const SOURCE_DEFAULT = 'default';

    public function __construct(
        public readonly string $crawlerId,
        public readonly string $userAgent,
        public readonly bool $blocked,
        public readonly string $decidedBy,
        public readonly string $governedBy,
        public readonly int $line = 0,
        public readonly string $rule = '',
        public readonly int $overriddenLine = 0,
        public readonly string $overriddenRule = '',
        public readonly bool $cloudflareBlocks = false,
        public readonly bool $onlyCloudflare = false
    ) {
    }

    public function hasOverriddenRule(): bool
    {
        return $this->overriddenLine > 0;
    }

    public function isOurs(): bool
    {
        return $this->decidedBy === self::SOURCE_MANAGED;
    }
}
