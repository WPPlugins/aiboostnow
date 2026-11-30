<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

defined('ABSPATH') or die;

interface ApplicationPort
{
    public function isSite(): bool;

    public function getBody(): string;

    public function setBody(string $body): void;

    public function language(): string;
}
