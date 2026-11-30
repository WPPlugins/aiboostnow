<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class SettingsRead
{
    public const OK         = 'ok';
    public const NOT_STORED = 'not_stored';
    public const UNREADABLE = 'unreadable';

    /** @param array<string,mixed> $settings */
    private function __construct(
        private readonly string $state,
        private readonly array $settings,
        private readonly string $detail
    ) {
    }

    /** @param array<string,mixed> $settings */
    public static function ok(array $settings): self
    {
        return new self(self::OK, $settings, '');
    }

    public static function notStored(): self
    {
        return new self(self::NOT_STORED, [], '');
    }

    public static function unreadable(string $detail = ''): self
    {
        return new self(self::UNREADABLE, [], $detail);
    }

    /**
     * @param array<string,mixed> $settings
     */
    public static function withDefaults(self $read, array $settings): self
    {
        return new self($read->state, $settings, $read->detail);
    }

    public function state(): string
    {
        return $this->state;
    }

    /**
     * @return array<string,mixed>
     */
    public function settings(): array
    {
        return $this->settings;
    }

    public function isUnreadable(): bool
    {
        return $this->state === self::UNREADABLE;
    }

    public function isKnown(): bool
    {
        return $this->state !== self::UNREADABLE;
    }

    public function detail(): string
    {
        return $this->detail;
    }
}
