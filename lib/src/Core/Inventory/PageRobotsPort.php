<?php

/**
 * @package     AiBoost\V1\Core\Inventory
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Inventory;

defined('ABSPATH') or die;

interface PageRobotsPort
{
    public static function canWrite(string $kind, int $id): bool;

    /** @phpstan-return list<string> */
    public static function writableKinds(): array;

    /**
     * @phpstan-param array<string,list<int>> $idsByKind kind => the ids on this page
     * @phpstan-return array<string,string> "kind#id" => the stored robots value
     */
    public function read(array $idsByKind): array;

    /** @phpstan-return array{ok:bool,reason:string} `reason` is a code, never a sentence; an empty robots value removes the page's own */
    public function write(string $kind, int $id, string $robots): array;
}
