<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

final class ContentValue
{
    public const KINDS = ['article', 'category', 'contact', 'tag', 'site', 'menu', 'user'];

    private function __construct(
        private readonly string $kind,
        private readonly int $entityId,
        private readonly string $field,
        private readonly string $value
    ) {
    }

    public static function of(string $kind, int $entityId, string $field, string $value): self
    {
        $kind  = trim($kind);
        $field = trim($field);

        if (!\in_array($kind, self::KINDS, true)) {
            throw new \InvalidArgumentException(
                'A ContentValue must name a known entity kind (' . implode(', ', self::KINDS)
                . '); got: ' . var_export($kind, true)
            );
        }
        if ($field === '' || preg_match('/^[a-z][a-z0-9_]*$/', $field) !== 1) {
            throw new \InvalidArgumentException(
                'A ContentValue must name the entity FIELD it came from, lower_snake_case; got: '
                . var_export($field, true)
            );
        }
        if (trim($value) === '') {
            throw new \InvalidArgumentException(
                'A ContentValue cannot be empty — an empty input emits nothing at all (box-contract rule 4).'
            );
        }

        return new self($kind, $entityId, $field, trim($value));
    }

    public static function orNull(string $kind, int $entityId, string $field, string $value): ?self
    {
        if (trim($value) === '') {
            return null;
        }

        return self::of($kind, $entityId, $field, $value);
    }

    public function kind(): string
    {
        return $this->kind;
    }

    public function entityId(): int
    {
        return $this->entityId;
    }

    public function field(): string
    {
        return $this->field;
    }

    public function contentKey(): string
    {
        return $this->kind . '/' . $this->entityId . '/' . $this->field;
    }

    public function value(): string
    {
        return $this->value;
    }
}
