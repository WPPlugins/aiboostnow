<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

interface WordPressContentLanguages
{
    public function publishedCount(): int;

    /** @phpstan-return list<array{tag:string,title:string,sef:string}> each language but the site's default, in the plugin's order */
    public function offered(): array;
}
