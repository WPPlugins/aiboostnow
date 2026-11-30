<?php

/**
 * @package     AiBoost\V1\Core\Box2
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box2;

use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerValue;
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class SocialTags
{
    /** @var array<string,list<TextValue|OwnerValue|ContentValue|DataValue>> property => values */
    private array $properties = [];

    /** @var array<string,list<TextValue|OwnerValue|ContentValue|DataValue>> name => values */
    private array $names = [];

    public function property(string $property, TextValue|OwnerValue|ContentValue|DataValue|null $value): void
    {
        if ($value === null) {
            return;
        }

        $this->properties[$property] = [$value];
    }

    public function addProperty(string $property, TextValue|OwnerValue|ContentValue|DataValue|null $value): void
    {
        if ($value === null) {
            return;
        }

        $this->properties[$property][] = $value;
    }

    public function name(string $name, TextValue|OwnerValue|ContentValue|DataValue|null $value): void
    {
        if ($value === null) {
            return;
        }

        $this->names[$name] = [$value];
    }

    public function hasProperty(string $property): bool
    {
        return isset($this->properties[$property]);
    }

    /**
     * @return list<array{0:string,1:TextValue|OwnerValue|ContentValue|DataValue}>
     */
    public function values(): array
    {
        $out = [];
        foreach ([$this->properties, $this->names] as $family) {
            foreach ($family as $key => $values) {
                foreach ($values as $value) {
                    $out[] = [$key, $value];
                }
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public function languageKeys(): array
    {
        $keys = [];
        foreach ($this->values() as [, $value]) {
            if ($value instanceof TextValue) {
                $keys[] = $value->key();
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return list<array{0:string,1:string}> [provenance, resolved text]
     */
    public function humanValues(TextProviderPort $provider): array
    {
        $out = [];
        foreach ($this->values() as [$key, $value]) {
            if ($value instanceof TextValue) {
                $out[] = ['ini:' . $value->key(), $value->render($provider)];
                continue;
            }
            if ($value instanceof OwnerValue) {
                $out[] = ['setting:' . $value->settingKey() . ' (' . $key . ')', $value->value()];
                continue;
            }
            if ($value instanceof ContentValue) {
                $out[] = ['content:' . $value->contentKey() . ' (' . $key . ')', $value->value()];
            }
        }

        return $out;
    }

    public function isEmpty(): bool
    {
        return $this->properties === [] && $this->names === [];
    }

    /**
     * @param bool $openGraph emit the `property` family
     * @param bool $twitter   emit the `twitter:` family
     */
    public function render(TextProviderPort $provider, bool $openGraph = true, bool $twitter = true): string
    {
        $lines = [];

        if ($openGraph) {
            foreach ($this->properties as $property => $values) {
                foreach ($values as $value) {
                    $line = self::tag('property', $property, self::resolve($value, $provider));
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                }
            }
        }

        if ($twitter) {
            foreach ($this->names as $name => $values) {
                foreach ($values as $value) {
                    $line = self::tag('name', $name, self::resolve($value, $provider));
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                }
            }
        }

        return implode("\n", $lines);
    }

    private static function resolve(
        TextValue|OwnerValue|ContentValue|DataValue $value,
        TextProviderPort $provider
    ): string {
        return $value instanceof TextValue ? $value->render($provider) : $value->value();
    }

    private static function tag(string $attribute, string $key, string $content): string
    {
        $escaped = htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        if (trim($escaped) === '' || trim($escaped) === "\u{FFFD}") {
            return '';
        }

        return '<meta ' . $attribute . '="' . htmlspecialchars($key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" content="' . $escaped . '">';
    }
}
