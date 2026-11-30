<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

interface TextProviderPort
{
    /**
     * @param array<string,string|int|float> $params sprintf-style named substitutions
     */
    public function translate(string $key, array $params = []): string;

    public function has(string $key): bool;
}
