<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

defined('ABSPATH') or die;

interface PickedItemsPort
{
    /**
     * @phpstan-param string    $picks one of Field::PICKABLE
     * @phpstan-param list<int> $ids
     * @phpstan-return array<int,string> id => slug; an id with no item is absent
     */
    public function slugs(string $picks, array $ids): array;

    /**
     * @phpstan-param string       $picks one of Field::PICKABLE
     * @phpstan-param list<string> $slugs
     * @phpstan-return array<string,list<int>> slug => the ids of every item on this site carrying it
     */
    public function carrying(string $picks, array $slugs): array;
}
