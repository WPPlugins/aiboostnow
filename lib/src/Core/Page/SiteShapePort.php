<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

interface SiteShapePort
{
    public function basePath(): string;

    /**
     * @return list<string>
     */
    public function sefLanguagePrefixes(): array;

    public function sefServedBare(): string;
}
