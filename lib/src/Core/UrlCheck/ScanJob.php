<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

final class ScanJob
{
    public const RUNNING   = 'running';
    public const DONE      = 'done';
    public const CANCELLED = 'cancelled';

    /** @var list<string> */
    public const STATUSES = [self::RUNNING, self::DONE, self::CANCELLED];

    /**
     * @param list<array{url:string,kind:string,title:string}> $queue   what is still to check, in order
     * @param list<array<string,mixed>>                        $results one {@see UrlVerdict::toArray()} per address done
     */
    public function __construct(
        public readonly int $id,
        public readonly string $status,
        public readonly int $total,
        public readonly array $queue,
        public readonly array $results,
        public readonly string $startedAt,
        public readonly string $finishedAt,
        public readonly string $updatedAt,
        public readonly bool $truncated = false
    ) {
    }

    public function done(): int
    {
        return \count($this->results);
    }

    public function currentUrl(): string
    {
        return $this->queue === [] ? '' : $this->queue[0]['url'];
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'status'           => $this->status,
            'total'            => $this->total,
            'done'             => $this->done(),
            'currentUrl'       => $this->currentUrl(),
            'results'          => $this->results,
            'flaggedAddresses' => $this->flaggedAddresses(),
            'startedAt'        => $this->startedAt,
            'finishedAt'       => $this->finishedAt,
            'updatedAt'        => $this->updatedAt,
            'truncated'        => $this->truncated,
        ];
    }

    public function flaggedAddresses(): int
    {
        $measured = [];
        foreach ($this->results as $result) {
            $measured[(string) ($result['url'] ?? '')] = $result;
        }
        unset($measured['']);

        return UrlGrouping::addresses(array_keys($measured), UrlGrouping::byUrl($measured), UrlGrouping::FLAGGED);
    }

    public function toSummary(): array
    {
        $out = $this->toArray();
        unset($out['results']);

        return $out;
    }
}
