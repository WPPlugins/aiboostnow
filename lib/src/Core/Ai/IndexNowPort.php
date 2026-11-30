<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

defined('ABSPATH') or die;

interface IndexNowPort
{
    /**
     * @param  array{host:string,key:string,keyLocation:string,urlList:list<string>} $payload
     * @return array{status:int,body:string} status 0 = no answer was read (see the class note)
     */
    public function submit(string $endpoint, array $payload): array;
}
