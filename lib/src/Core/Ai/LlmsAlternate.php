<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

defined('ABSPATH') or die;

final class LlmsAlternate
{
    private function __construct(
        public readonly string $language,
        public readonly string $href
    ) {
    }

    public static function of(string $language, string $href): ?self
    {
        $language = trim($language);
        $href     = trim($href);

        if ($language === '' || $href === '') {
            return null;
        }
        if (!str_starts_with($href, 'http://') && !str_starts_with($href, 'https://')) {
            return null;
        }
        if (preg_match('/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})*$/', $language) !== 1) {
            return null;
        }

        return new self($language, $href);
    }

    public function toSuffix(): string
    {
        return '[' . $this->language . '](' . $this->href . ')';
    }
}
