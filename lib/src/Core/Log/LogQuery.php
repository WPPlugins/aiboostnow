<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

final class LogQuery
{
    public const MAX_LIMIT     = 200;
    public const DEFAULT_LIMIT = 50;

    public const MAX_TERM = 200;

    public const FRONTEND_PREFIX = 'frontend:';

    public const ORIGIN_ANY      = 'all';
    public const ORIGIN_BACKEND  = 'backend';
    public const ORIGIN_FRONTEND = 'frontend';

    /** @param string[] $severities */
    private function __construct(
        public readonly array $severities,
        public readonly string $source,
        public readonly string $term,
        public readonly string $origin,
        public readonly int $limit,
        public readonly int $offset
    ) {
    }

    /**
     * @param string $severitiesCsv comma-separated; empty means "every severity"
     */
    public static function of(
        string $severitiesCsv = '',
        string $source = '',
        string $term = '',
        int $limit = self::DEFAULT_LIMIT,
        int $offset = 0,
        string $origin = self::ORIGIN_ANY
    ): self {
        return new self(
            $severitiesCsv === '' ? [] : Severity::keepKnown(explode(',', $severitiesCsv)),
            self::cleanSource($source),
            self::cleanTerm($term),
            \in_array($origin, [self::ORIGIN_BACKEND, self::ORIGIN_FRONTEND], true)
                ? $origin
                : self::ORIGIN_ANY,
            max(1, min(self::MAX_LIMIT, $limit)),
            max(0, $offset)
        );
    }

    public function hasOrigin(): bool
    {
        return $this->origin !== self::ORIGIN_ANY;
    }

    private static function cleanSource(string $source): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_:\-.\\\\]/', '', trim($source)) ?? '';

        return substr($clean, 0, LogPolicy::MAX_SOURCE);
    }

    private static function cleanTerm(string $term): string
    {
        return substr(trim($term), 0, self::MAX_TERM);
    }

    public const ESCAPE_CHAR = '!';

    public function likeTerm(): string
    {
        $escaped = str_replace(
            [self::ESCAPE_CHAR, '%', '_'],
            [self::ESCAPE_CHAR . self::ESCAPE_CHAR, self::ESCAPE_CHAR . '%', self::ESCAPE_CHAR . '_'],
            $this->term
        );

        return '%' . $escaped . '%';
    }

    public function hasTerm(): bool
    {
        return $this->term !== '';
    }

    public function hasSource(): bool
    {
        return $this->source !== '';
    }

    public function hasSeverityFilter(): bool
    {
        return $this->severities !== [];
    }
}
