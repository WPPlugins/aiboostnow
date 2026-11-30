<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

defined('ABSPATH') or die;

interface ImportRecordsPort
{
    /** @phpstan-param array<string,mixed> $record what ImportRecord::of() built */
    public function add(array $record): void;

    /** @phpstan-return list<array{id:int,ranAt:string,userName:string,fileVersion:string,replaced:int,notIn:int}> the newest first, at most ImportRecord::KEEP */
    public function latest(): array;

    /** @phpstan-return array<string,mixed>|null */
    public function one(int $id): ?array;
}
