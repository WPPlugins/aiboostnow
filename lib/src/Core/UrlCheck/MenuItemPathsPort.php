<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

interface MenuItemPathsPort
{
    /** @phpstan-return list<array{id:int,path:string,language?:string}> */
    public function published(): array;

    /**
     * @phpstan-param list<string> $sefCodes
     * @phpstan-return array<string,string> SEF code => language tag
     */
    public function tagsBySef(array $sefCodes): array;

    public function tagServedBare(): string;
}
