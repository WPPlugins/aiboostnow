<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

defined('ABSPATH') or die;

interface BusinessTypesTree
{
    /** @phpstan-return array<string,array{0:string,1:string}> type => [the basic type it rests on, its group], in screen order */
    public function businessTypes(): array;

    /** @phpstan-return list<string> the groups of businessTypes(), in screen order */
    public function businessGroups(): array;

    /** @phpstan-return array<string,string> group => the type its picker category is named after */
    public function categoryAnchors(): array;

    /** @phpstan-return array<string,string> group => the group whose picker category lists its types */
    public function foldedGroups(): array;

    /** @phpstan-return list<string> the types schema.org bases on Organization, which publish no place */
    public function typesWithNoPlace(): array;

    /** @phpstan-return list<string> the types that publish no founding date, logo or coordinates */
    public function typesWithoutOrganisationFacts(): array;
}
