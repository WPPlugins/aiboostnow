<?php

/**
 * @package     AiBoost\V1\Core\Http
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Http;

defined('ABSPATH') or die;

interface HttpWirePort
{
    /**
     * @phpstan-param array<string,string> $headers the request's headers, name => value
     * @phpstan-param string|null $body the request's body as it is sent, null for none
     * @phpstan-return array{body:?string,http:?int,location:string,headers:list<string>,error:string} one answer, no redirect followed; `error` is '', SelfFetch::TIMED_OUT or SelfFetch::TRANSPORT_ERROR
     */
    public function send(string $url, string $method, float $timeout, string $userAgent, array $headers, ?string $body): array;
}
