<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

final class DataValue
{
    private function __construct(
        private readonly string $value,
        private readonly string $why,
        private readonly bool $numeric = false,
        private readonly bool $boolean = false
    ) {
    }

    /**
     * @param string $why Short reason this value needs no language key — e.g.
     */
    public static function of(string $value, string $why): self
    {
        if (trim($why) === '') {
            throw new \InvalidArgumentException('A DataValue must say why it carries no language key.');
        }

        return new self($value, trim($why));
    }

    public static function orNull(string $value, string $why): ?self
    {
        if (trim($value) === '') {
            return null;
        }

        return self::of($value, $why);
    }

    public static function ofInt(int $value, string $why): self
    {
        if (trim($why) === '') {
            throw new \InvalidArgumentException('A DataValue must say why it carries no language key.');
        }

        return new self((string) $value, trim($why), true);
    }

    public static function ofBool(bool $value, string $why): self
    {
        if (trim($why) === '') {
            throw new \InvalidArgumentException('A DataValue must say why it carries no language key.');
        }

        return new self($value ? 'true' : 'false', trim($why), false, true);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function isNumeric(): bool
    {
        return $this->numeric;
    }

    public function isBoolean(): bool
    {
        return $this->boolean;
    }

    public function why(): string
    {
        return $this->why;
    }
}
