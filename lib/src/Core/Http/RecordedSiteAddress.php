<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

final class RecordedSiteAddress
{
    public const ROW_KEY = 'site_address';

    private ?string $recorded = null;

    public function __construct(private readonly RecordedSiteAddressPort $port)
    {
    }

    public function record(string $root): void
    {
        $address = rtrim(trim($root), '/');
        if (OwnOrigin::of($address) === null || $address === $this->recorded()) {
            return;
        }

        $encoded = json_encode(['address' => $address], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            return;
        }

        try {
            $this->port->writeRawJson($encoded);
        } catch (\Throwable $e) {
            return;
        }

        $this->recorded = $address;
    }

    public function recorded(): string
    {
        if ($this->recorded !== null) {
            return $this->recorded;
        }

        try {
            $decoded = json_decode($this->port->readRawJson(), true);
        } catch (\Throwable $e) {
            return '';
        }

        $address = \is_array($decoded) && \is_string($decoded['address'] ?? null) ? $decoded['address'] : '';

        return $this->recorded = OwnOrigin::of($address) === null ? '' : $address;
    }

    public function ownAddress(string $liveSite, string $requested): string
    {
        if ($liveSite !== '') {
            return $liveSite;
        }

        $site = self::place($this->recorded());

        return $site !== null && $site === self::place($requested) ? rtrim(trim($requested), '/') : '';
    }

    /** @phpstan-return array{0:string,1:int,2:string}|null */
    private static function place(string $url): ?array
    {
        $wire = HttpUrl::forRequest(rtrim(trim($url), '/'));
        $parts = $wire === null ? false : parse_url($wire);
        if (!\is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $port = (int) ($parts['port'] ?? 0);
        if ($port === (strtolower((string) ($parts['scheme'] ?? '')) === 'http' ? 80 : 443)) {
            $port = 0;
        }

        return [strtolower((string) $parts['host']), $port, rtrim((string) ($parts['path'] ?? ''), '/')];
    }
}
