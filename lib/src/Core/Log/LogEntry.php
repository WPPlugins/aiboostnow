<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

final class LogEntry
{
    /** @param array<string,mixed> $context */
    private function __construct(
        public readonly string $severity,
        public readonly string $source,
        public readonly string $message,
        public readonly array $context,
        public readonly string $requestId
    ) {
    }

    /**
     * @param array<string,mixed> $context
     */
    public static function of(
        string $severity,
        string $message,
        array $context = [],
        string $source = '',
        string $requestId = ''
    ): self {
        return new self(
            Severity::isKnown($severity) ? $severity : Severity::ERROR,
            self::clip(trim($source), LogPolicy::MAX_SOURCE),
            self::clip(trim($message), LogPolicy::MAX_MESSAGE),
            $context,
            self::clip(trim($requestId), 32)
        );
    }

    /**
     * @param array<string,mixed> $context caller context, which wins over ours
     */
    public static function ofThrowable(
        string $severity,
        \Throwable $e,
        array $context = [],
        string $source = '',
        string $requestId = ''
    ): self {
        return self::of(
            $severity,
            $e->getMessage(),
            array_merge([
                'exception' => \get_class($e),
                'file'      => $e->getFile() . ':' . $e->getLine(),
                'trace'     => self::clip($e->getTraceAsString(), 4000),
            ], $context),
            $source,
            $requestId
        );
    }

    public function contextJson(): string
    {
        if ($this->context === []) {
            return '';
        }

        $encoded = json_encode(
            $this->context,
            JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return \is_string($encoded) ? self::clip($encoded, LogPolicy::MAX_CONTEXT) : '';
    }

    private static function clip(string $value, int $max): string
    {
        if (\strlen($value) <= $max) {
            return $value;
        }

        $cut = substr($value, 0, $max);
        $i = \strlen($cut) - 1;
        while ($i >= 0 && (\ord($cut[$i]) & 0xC0) === 0x80) {
            $i--;
        }
        if ($i >= 0) {
            $lead   = \ord($cut[$i]);
            $needed = match (true) {
                ($lead & 0x80) === 0x00 => 1,
                ($lead & 0xE0) === 0xC0 => 2,
                ($lead & 0xF0) === 0xE0 => 3,
                ($lead & 0xF8) === 0xF0 => 4,
                default                 => 1,
            };
            if ($i + $needed > \strlen($cut)) {
                $cut = substr($cut, 0, $i);
            }
        }

        return $cut;
    }
}
