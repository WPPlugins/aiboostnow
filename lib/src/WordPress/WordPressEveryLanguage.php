<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

interface WordPressEveryLanguage
{
    /**
     * @phpstan-template T
     * @phpstan-param \Closure():T $read
     * @phpstan-return T what $read answers with every language's posts and terms listed, each at the address it is served at
     */
    public function read(\Closure $read): mixed;
}
