<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\ExtensionTargets;

defined('ABSPATH') or die;

interface ExtensionRowsTree
{
    /**
     * @phpstan-param array<string,mixed> $settings the values the site publishes, not the stored ones
     * @phpstan-param list<array{slot:string,kept:string,refused:string}> $refusals
     * @phpstan-param array<ExtensionFindingsPort> $findings
     * @phpstan-return list<HealthRow>
     */
    public function extensionRows(Artefact $page, array $settings, ?ExtensionTargets $targets, array $refusals, array $findings): array;
}
