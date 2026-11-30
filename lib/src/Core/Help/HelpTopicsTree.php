<?php

/**
 * @package     AiBoost\V1\Core\Help
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Help;

defined('ABSPATH') or die;

interface HelpTopicsTree
{
    /** @phpstan-return array<string,string> help topic => the language key that heads it */
    public function helpTopics(): array;
}
