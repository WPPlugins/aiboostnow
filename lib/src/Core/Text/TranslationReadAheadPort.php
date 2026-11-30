<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

interface TranslationReadAheadPort
{
    /**
     * @phpstan-param array<string,array<int,?string>> $rows
     * @phpstan-param list<string>                     $languages
     * @phpstan-param list<string>                     $fields
     */
    public function readAhead(array $rows, array $languages, array $fields): void;
}
