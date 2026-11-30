<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

final class OwnOrigin
{
    private function __construct(
        private readonly string $scheme,
        private readonly string $host,
        private readonly int $port,
        private readonly string $basePath
    ) {
    }

    /**
     * @param string $siteRoot the install's own base URL, from the adapter
     */
    public static function of(string $siteRoot): ?self
    {
        $parts = self::partsOf($siteRoot);
        if ($parts === null) {
            return null;
        }

        $path = trim($parts['path'], '/');

        return new self($parts['scheme'], $parts['host'], $parts['port'], $path === '' ? '' : '/' . $path);
    }

    /** @phpstan-return array{scheme:string,host:string,port:int,path:string,wire:string}|null */
    public static function partsOf(string $url): ?array
    {
        $wire = HttpUrl::forRequest($url);
        if ($wire === null) {
            return null;
        }

        $parts = parse_url($wire);
        if (!is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return [
            'scheme' => $scheme,
            'host'   => strtolower((string) $parts['host']),
            'port'   => (int) ($parts['port'] ?? ($scheme === 'http' ? 80 : 443)),
            'path'   => rtrim((string) ($parts['path'] ?? ''), '/'),
            'wire'   => $wire,
        ];
    }

    public function allow(string $url): ?string
    {
        $parts = self::partsOf($url);
        if ($parts === null || $parts['host'] !== $this->host) {
            return null;
        }

        return \in_array([$parts['scheme'], $parts['port']], $this->allowedOrigins(), true) ? $parts['wire'] : null;
    }

    /**
     * @return list<array{0:string,1:int}>
     */
    private function allowedOrigins(): array
    {
        $own = [[$this->scheme, $this->port]];

        return $this->scheme === 'http' && $this->port === 80
            ? [...$own, ['https', 443]]
            : $own;
    }

    public function guard(): \Closure
    {
        return fn (string $url): ?string => $this->allow($url);
    }

    public function url(string $path): string
    {
        $port = ($this->scheme === 'http' && $this->port === 80)
            || ($this->scheme === 'https' && $this->port === 443)
            ? ''
            : ':' . $this->port;

        $tail = ltrim($path, '/');

        return $this->scheme . '://' . $this->host . $port . $this->basePath . '/' . $tail;
    }
}
