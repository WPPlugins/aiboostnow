<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

defined('ABSPATH') or die;

final class TaskFields
{
    /**
     * @phpstan-param \Closure(string, mixed, string):mixed $get
     * @phpstan-param \Closure(string):bool $exists
     */
    private function __construct(
        private readonly \Closure $get,
        private readonly \Closure $exists
    ) {
    }

    /**
     * @phpstan-param \Closure(string, mixed, string):mixed $get name, default, filter => the filtered value
     * @phpstan-param \Closure(string):bool $exists
     */
    public static function over(\Closure $get, \Closure $exists): self
    {
        return new self($get, $exists);
    }

    /** @phpstan-param array<array-key,mixed> $values the request's fields, unslashed */
    public static function fromArray(array $values): self
    {
        return new self(
            static fn (string $name, mixed $default, string $filter): mixed => \array_key_exists($name, $values)
                ? self::filtered($values[$name], $default, $filter)
                : $default,
            static fn (string $name): bool => \array_key_exists($name, $values)
        );
    }

    public function cmd(string $name, string $default = ''): string
    {
        return (string) ($this->get)($name, $default, 'cmd');
    }

    public function word(string $name, string $default = ''): string
    {
        return (string) ($this->get)($name, $default, 'word');
    }

    public function string(string $name, string $default = ''): string
    {
        return (string) ($this->get)($name, $default, 'string');
    }

    public function int(string $name, int $default = 0): int
    {
        $value = ($this->get)($name, $default, 'int');
        if (\is_array($value)) {
            throw new \UnexpectedValueException('the field ' . $name . ' arrived as a list where one number belongs');
        }

        return (int) $value;
    }

    public function raw(string $name, mixed $default = null): mixed
    {
        return ($this->get)($name, $default, 'raw');
    }

    /** @phpstan-param array<array-key,mixed> $default @phpstan-return array<array-key,mixed> */
    public function array(string $name, array $default = []): array
    {
        return (array) ($this->get)($name, $default, 'array');
    }

    public function exists(string $name): bool
    {
        return ($this->exists)($name);
    }

    public static function filtered(mixed $value, mixed $default, string $filter): mixed
    {
        if ($filter === 'raw') {
            return $value;
        }
        if ($filter === 'array') {
            return (array) $value;
        }
        if (!\is_scalar($value) && $value !== null) {
            return $default;
        }
        $text = (string) $value;

        return match ($filter) {
            'cmd'    => ltrim((string) preg_replace('/[^A-Z0-9_\.-]/i', '', $text), '.'),
            'word'   => (string) preg_replace('/[^A-Z_]/i', '', $text),
            'int'    => preg_match('/[-+]?[0-9]+/', $text, $digits) === 1 ? (int) $digits[0] : 0,
            'string' => self::withoutTags(html_entity_decode($text, ENT_QUOTES, 'UTF-8')),
            default  => $text,
        };
    }

    private static function withoutTags(string $text): string
    {
        do {
            $before = $text;
            $text   = strip_tags($text);
        } while ($text !== $before);

        return $text;
    }
}
