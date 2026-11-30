<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class WordPressServedFileResponder
{
    /**
     * @phpstan-param \Closure(string):void $header
     * @phpstan-param \Closure():bool $finish
     * @phpstan-param \Closure():void $close
     */
    public function __construct(
        private readonly \Closure $header,
        private readonly \Closure $finish,
        private readonly \Closure $close
    ) {
    }

    public static function forRequest(): self
    {
        return new self(
            static function (string $line): void {
                if (!headers_sent()) {
                    header($line, true);
                }
            },
            self::finishRequest(...),
            static function (): void {
                exit;
            }
        );
    }

    public static function canFinishEarly(): bool
    {
        return \function_exists('fastcgi_finish_request') || \function_exists('litespeed_finish_request');
    }

    /** @phpstan-return array<string,string> WordPress's own, without Last-Modified, which it carries as false */
    public static function noCacheHeaders(): array
    {
        return array_filter(wp_get_nocache_headers(), static fn (mixed $value): bool => is_string($value) && $value !== '');
    }

    public function send(string $body, string $contentType, bool $noindex, ?\Closure $after = null): void
    {
        $headers = ['Content-Type' => $contentType, 'X-Content-Type-Options' => 'nosniff'];
        if ($noindex) {
            $headers['X-Robots-Tag'] = 'noindex';
        }
        foreach ([...$headers, ...self::noCacheHeaders()] as $name => $value) {
            ($this->header)($name . ': ' . $value);
        }

        echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the body is the plain-text file Core built, sent under its own Content-Type; escaping it would change the file.

        if ($after !== null && ($this->finish)()) {
            try {
                $after();
            } catch (\Throwable) {
            }
        }

        ($this->close)();
    }

    private static function finishRequest(): bool
    {
        if (\function_exists('fastcgi_finish_request')) {
            return fastcgi_finish_request();
        }
        if (\function_exists('litespeed_finish_request')) {
            return litespeed_finish_request();
        }

        return false;
    }
}
