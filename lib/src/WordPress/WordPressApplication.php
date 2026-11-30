<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Cms\ApplicationPort;

defined('ABSPATH') or die;

final class WordPressApplication implements ApplicationPort
{
    private string $body = '';

    public function isSite(): bool
    {
        return !is_admin();
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
    }

    public function language(): string
    {
        return str_replace('_', '-', determine_locale());
    }
}
