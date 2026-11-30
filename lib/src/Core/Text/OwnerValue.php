<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

final class OwnerValue
{
    private function __construct(
        private readonly string $settingKey,
        private readonly string $value
    ) {
    }

    public static function ofSetting(string $settingKey, string $value): self
    {
        $settingKey = trim($settingKey);
        if (!Registry::has($settingKey)) {
            throw new \InvalidArgumentException(
                'An OwnerValue must name a manifest-declared setting; got: ' . var_export($settingKey, true)
            );
        }
        if (trim($value) === '') {
            throw new \InvalidArgumentException(
                'An OwnerValue cannot be empty — an empty input emits nothing at all (box-contract rule 4).'
            );
        }

        return new self($settingKey, $value);
    }

    public static function orNull(string $settingKey, string $value): ?self
    {
        if (trim($value) === '') {
            return null;
        }

        return self::ofSetting($settingKey, $value);
    }

    public function settingKey(): string
    {
        return $this->settingKey;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function withValue(string $value): self
    {
        return self::ofSetting($this->settingKey, $value);
    }
}
