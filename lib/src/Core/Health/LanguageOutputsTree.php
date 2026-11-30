<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

interface LanguageOutputsTree
{
    /**
     * @phpstan-param array<string,mixed> $settings the values the site publishes
     * @phpstan-return string the message key, or '' when no extension of the tree's writes the language
     */
    public function languageOutputs(array $settings, bool $singleLanguage): string;
}
