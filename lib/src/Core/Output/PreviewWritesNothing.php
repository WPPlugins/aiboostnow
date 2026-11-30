<?php

/**
 * @package     AiBoost\V1\Core\Output
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Output;

defined('ABSPATH') or die;

final class PreviewWritesNothing
{
    /** @phpstan-var list<\Closure():bool> */
    private array $toldBy = [];

    /** @phpstan-param \Closure():bool $isPreview */
    public function toldBy(\Closure $isPreview): void
    {
        $this->toldBy[] = $isPreview;
    }

    public function isPreview(): bool
    {
        foreach ($this->toldBy as $isPreview) {
            try {
                if ($isPreview() === true) {
                    return true;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return false;
    }
}
