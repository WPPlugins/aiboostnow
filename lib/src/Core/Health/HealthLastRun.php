<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

final class HealthLastRun
{
    public const ROW_KEY = 'health_last_run';

    public function __construct(private readonly HealthLastRunPort $port)
    {
    }

    /**
     * @phpstan-param list<array<string,mixed>> $rows
     * @phpstan-return array{rows: list<array<string,mixed>>, ranAt: string}
     */
    public function keep(array $rows, string $ranAt): array
    {
        $run     = ['rows' => $rows, 'ranAt' => $ranAt];
        $encoded = json_encode($run, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($encoded === false) {
            return $run;
        }

        try {
            $this->port->writeRawJson($encoded);
        } catch (\Throwable $e) {
            return $run;
        }

        return $run;
    }

    public function forget(): void
    {
        if ($this->read() === null) {
            return;
        }

        try {
            $this->port->writeRawJson('');
        } catch (\Throwable $e) {
            return;
        }
    }

    /** @phpstan-return array{rows: list<array<string,mixed>>, ranAt: string}|null */
    public function read(): ?array
    {
        try {
            $json = $this->port->readRawJson();
        } catch (\Throwable $e) {
            return null;
        }

        $decoded = $json === '' ? null : json_decode($json, true);
        if (!\is_array($decoded)) {
            return null;
        }

        $rows  = $decoded['rows'] ?? null;
        $ranAt = $decoded['ranAt'] ?? null;
        if (!\is_array($rows) || !array_is_list($rows) || !\is_string($ranAt) || $ranAt === '') {
            return null;
        }

        return ['rows' => array_values(array_filter($rows, 'is_array')), 'ranAt' => $ranAt];
    }
}
