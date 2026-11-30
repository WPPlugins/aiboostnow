<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

interface ScanStorePort
{
    public function usable(): string;

    public function running(): ?ScanJob;

    /**
     * @phpstan-param list<array{url:string,kind:string,title:string}> $queue
     * @phpstan-return int|null null when the table is unusable or an older run is still open
     */
    public function start(array $queue, bool $truncated): ?int;

    public function latest(): ?ScanJob;

    /** @phpstan-param list<array<string,mixed>> $results the verdicts this step produced */
    public function advance(int $id, array $results): ?ScanJob;

    public function cancel(int $id): ?ScanJob;

    public function read(int $id): ?ScanJob;

    /** @phpstan-return array<string,array<string,mixed>> address → its newest verdict, with `checkedAt` */
    public function latestByUrl(): array;
}
