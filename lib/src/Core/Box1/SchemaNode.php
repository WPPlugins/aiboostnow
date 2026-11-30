<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerValue;
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class SchemaNode
{
    /**
     * @var array<string, TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|list<TextValue|OwnerValue|ContentValue|DataValue|SchemaNode>>
     */
    private array $properties = [];

    private bool $isReference = false;

    /**
     * @param string $type schema.org type token — `Organization`, `BlogPosting`.
     * @param string $id   the node's `@id`, '' for a node that needs none. It is
     */
    private function __construct(
        private readonly string $type,
        private readonly string $id
    ) {
    }

    public static function of(string $type, string $id = ''): self
    {
        $type = trim($type);
        if (preg_match('/^[A-Z][A-Za-z0-9]*$/', $type) !== 1) {
            throw new \InvalidArgumentException(
                'A schema node needs a schema.org type token (UpperCamelCase); got: ' . var_export($type, true)
            );
        }

        return new self($type, trim($id));
    }

    public static function reference(string $type, string $id): self
    {
        $id = trim($id);
        if ($id === '') {
            throw new \InvalidArgumentException('A schema reference needs the @id it points at.');
        }

        $node = self::of($type, $id);
        $node->isReference = true;

        return $node;
    }

    public function isReference(): bool
    {
        return $this->isReference;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function id(): string
    {
        return $this->id;
    }

    /**
     * @param TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|list<TextValue|OwnerValue|ContentValue|DataValue|SchemaNode> $value
     */
    public function set(
        string $name,
        TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|array $value
    ): self {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('A schema property needs a name.');
        }
        if (\is_array($value)) {
            if ($value === []) {
                return $this;
            }
            $kept = [];
            foreach ($value as $item) {
                if (
                    !$item instanceof self
                    && !$item instanceof TextValue
                    && !$item instanceof OwnerValue
                    && !$item instanceof ContentValue
                    && !$item instanceof DataValue
                ) {
                    throw new \InvalidArgumentException(
                        'A list-valued schema property may only hold SchemaNodes or declared value types; got: '
                        . get_debug_type($item)
                    );
                }
                if ($item instanceof self && $item->isEmpty()) {
                    continue;
                }
                $kept[] = $item;
            }
            if ($kept === []) {
                return $this;
            }
            $value = $kept;
        }

        if ($value instanceof self && $value->isEmpty()) {
            return $this;
        }

        $this->properties[$name] = $value;

        return $this;
    }

    public function setOrSkip(
        string $name,
        TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|null $value
    ): self {
        if ($value === null) {
            return $this;
        }

        return $this->set($name, $value);
    }

    /** @phpstan-return TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|list<TextValue|OwnerValue|ContentValue|DataValue|SchemaNode>|null */
    public function property(string $name): TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|array|null
    {
        return $this->properties[trim($name)] ?? null;
    }

    /** @return list<string> the property names recorded, in order */
    public function propertyNames(): array
    {
        return array_keys($this->properties);
    }

    /**
     * @return list<string> in no particular order, '' never included
     */
    public function allIds(): array
    {
        $ids = $this->id !== '' ? [$this->id] : [];
        foreach ($this->properties as $value) {
            foreach ($this->flatten($value) as $item) {
                if ($item instanceof self) {
                    $ids = [...$ids, ...$item->allIds()];
                }
            }
        }

        return array_values(array_unique($ids));
    }

    public function isEmpty(): bool
    {
        return $this->properties === [] && !$this->isReference;
    }

    /**
     * @return list<string>
     */
    public function languageKeys(): array
    {
        $keys = [];
        foreach ($this->properties as $value) {
            foreach ($this->flatten($value) as $item) {
                if ($item instanceof TextValue) {
                    $keys[] = $item->key();
                    continue;
                }
                if ($item instanceof self) {
                    $keys = [...$keys, ...$item->languageKeys()];
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return list<array{0:string,1:string}> [provenance, text]
     */
    public function humanValues(TextProviderPort $provider): array
    {
        $out = [];
        foreach ($this->properties as $name => $value) {
            foreach ($this->flatten($value) as $item) {
                if ($item instanceof TextValue) {
                    $out[] = ['ini:' . $item->key(), $item->render($provider)];
                    continue;
                }
                if ($item instanceof OwnerValue) {
                    $out[] = ['setting:' . $item->settingKey() . ' (' . $name . ')', $item->value()];
                    continue;
                }
                if ($item instanceof ContentValue) {
                    $out[] = ['content:' . $item->contentKey() . ' (' . $name . ')', $item->value()];
                    continue;
                }
                if ($item instanceof self) {
                    $out = [...$out, ...$item->humanValues($provider)];
                }
            }
        }

        return $out;
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(TextProviderPort $provider): array
    {
        $out = ['@type' => $this->type];
        if ($this->id !== '') {
            $out['@id'] = $this->id;
        }

        foreach ($this->properties as $name => $value) {
            $out[$name] = $this->resolve($value, $provider);
        }

        return $out;
    }

    /**
     * @param  TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|list<mixed> $value
     * @return string|int|bool|array<mixed>
     */
    private function resolve(
        TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|array $value,
        TextProviderPort $provider
    ): string|int|bool|array {
        if (\is_array($value)) {
            $out = [];
            foreach ($value as $item) {
                /** @var TextValue|OwnerValue|ContentValue|DataValue|SchemaNode $item */
                $out[] = $this->resolve($item, $provider);
            }

            return $out;
        }
        if ($value instanceof TextValue) {
            return $value->render($provider);
        }
        if ($value instanceof self) {
            return $value->toArray($provider);
        }
        if ($value instanceof DataValue && $value->isNumeric()) {
            return (int) $value->value();
        }
        if ($value instanceof DataValue && $value->isBoolean()) {
            return $value->value() === 'true';
        }

        return $value->value();
    }

    /**
     * @param  TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|list<mixed> $value
     * @return list<mixed>
     */
    private function flatten(
        TextValue|OwnerValue|ContentValue|DataValue|SchemaNode|array $value
    ): array {
        return \is_array($value) ? array_values($value) : [$value];
    }
}
