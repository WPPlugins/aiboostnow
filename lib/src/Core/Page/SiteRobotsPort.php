<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

defined('ABSPATH') or die;

/** @see docs/adr/0003-per-page-robots-mirrors-joomlas-own-control.md */
interface SiteRobotsPort
{
    public function siteRobots(): string;
}
