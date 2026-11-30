<?php

/**
 * @package     AiBoost\V1\Core\Picker
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Picker;

defined('ABSPATH') or die;

interface PickerSourcePort
{
    public const LIMIT = 30;

    /** @phpstan-return list<array{id:int,title:string,meta:string}> at most LIMIT rows of one of Field::PICKABLE, by title */
    public function search(string $picks, string $term): array;

    /**
     * @phpstan-param list<int> $ids
     * @phpstan-return array<int,string> id => title, '' when the row no longer exists
     */
    public function titles(string $picks, array $ids): array;
}
