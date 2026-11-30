<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

final class PinnedOrigin
{
    private function __construct(private readonly string $host)
    {
    }

    /**
     * @param string $host the bare host name, e.g. `example.com`
     */
    public static function host(string $host): self
    {
        return new self(strtolower(trim($host)));
    }

    public function allow(string $url): ?string
    {
        $wire = HttpUrl::forRequest($url);
        if ($wire === null) {
            return null;
        }

        $parts = parse_url($wire);
        if (!\is_array($parts) || empty($parts['host'])) {
            return null;
        }

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return null;
        }
        if (strtolower((string) $parts['host']) !== $this->host) {
            return null;
        }
        if ((int) ($parts['port'] ?? 443) !== 443) {
            return null;
        }

        return $wire;
    }

    public function guard(): \Closure
    {
        return fn (string $url): ?string => $this->allow($url);
    }

    public function url(string $path): string
    {
        return 'https://' . $this->host . '/' . ltrim($path, '/');
    }

    public function hostName(): string
    {
        return $this->host;
    }
}
