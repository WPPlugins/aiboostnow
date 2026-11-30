<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Extensions\ExtensionTargets;

defined('ABSPATH') or die;

final class ExtensionHealthRows
{
    /**
     * @phpstan-param list<array{slot:string,kept:string,refused:string}> $refusals
     * @phpstan-param array<ExtensionFindingsPort> $findings
     */
    public function __construct(
        private readonly ?ExtensionTargets $targets = null,
        private readonly array $refusals = [],
        private readonly array $findings = []
    ) {
    }

    /**
     * @phpstan-param array<string,mixed> $settings the values the site publishes, not the stored ones, so a choice held off reads as off
     * @phpstan-return list<HealthRow>
     */
    public function rows(Artefact $page, array $settings): array
    {
        $rows = [];
        foreach (BuiltTrees::answering(ExtensionRowsTree::class) as $tree) {
            array_push($rows, ...$tree->extensionRows($page, $settings, $this->targets, $this->refusals, $this->findings));
        }

        return $rows;
    }
}
