<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Extensions\BuiltTrees;

defined('ABSPATH') or die;

enum ResetScope: string
{
    case Owner = 'owner';

    case Operator = 'operator';

    /** @phpstan-return list<string> */
    public function clears(): array
    {
        $core = match ($this) {
            self::Owner => [
                ResetTarget::SETTINGS_MAIN,
                ResetTarget::SETTINGS_HEALTH_RUN,
                ResetTarget::IMPORT_RECORDS,
            ],
            self::Operator => ResetTarget::all(),
        };

        $trees = [];
        foreach (BuiltTrees::answering(ResetTargetsTree::class) as $tree) {
            foreach ($tree->resetTargets() as $target => $narrowest) {
                if ($this === self::Operator || $narrowest === $this) {
                    $trees[] = $target;
                }
            }
        }

        return array_values(array_unique([...$core, ...$trees]));
    }

    public function removesContent(): bool
    {
        return array_intersect($this->clears(), ResetTarget::takesContent()) !== [];
    }
}
