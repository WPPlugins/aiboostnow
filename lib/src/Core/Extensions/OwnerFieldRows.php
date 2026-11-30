<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

#[ExtensionSlot('owner_field_rows', ExtensionSlots::APPEND)]
interface OwnerFieldRows extends ExtensionReset
{
    /** @phpstan-return array<string,array<string,string>> field key => language => value, every row held */
    public function all(): array;

    /**
     * @phpstan-param array<string,array<string,string>> $rows field key => language => value; '' takes the row away
     * @phpstan-param list<string> $languages the languages a row may be stored under
     * @phpstan-return array{written:list<string>,refused:list<string>} "field|language" pairs
     */
    public function save(array $rows, array $languages): array;
}
