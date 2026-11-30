<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class StoredSettings
{
    /** @phpstan-param array<string,mixed> $settings */
    public function __construct(
        private readonly string $rawJson,
        private readonly array $settings
    ) {
    }

    public function rawJson(): string
    {
        return $this->rawJson;
    }

    /** @phpstan-return array<string,mixed> */
    public function settings(): array
    {
        return $this->settings;
    }
}
