<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

interface IndexingPagesPort
{
    /** @phpstan-return array{items:list<array{id:int,title:string,path:string,link:string,robots:string,sef:string}>,truncated:bool,total:int} */
    public function menuItems(): array;
}
