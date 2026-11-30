<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

final class TextValue
{
    /** @param array<string,string|int|float> $params */
    private function __construct(
        private readonly string $key,
        private readonly array $params
    ) {
    }

    /**
     * @param array<string,string|int|float> $params
     */
    public static function ofKey(string $key, array $params = []): self
    {
        $key = trim($key);
        if ($key === '' || !preg_match('/^[A-Z][A-Z0-9_]{3,}$/', $key)) {
            throw new \InvalidArgumentException(
                'A TextValue needs an UPPER_SNAKE language key; got: ' . var_export($key, true)
            );
        }

        return new self($key, $params);
    }

    public function key(): string
    {
        return $this->key;
    }

    /** @return array<string,string|int|float> */
    public function params(): array
    {
        return $this->params;
    }

    public function render(TextProviderPort $provider): string
    {
        return $provider->translate($this->key, $this->params);
    }
}
