<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

final class ExtensionTargets
{
    public const BY_TRANSLATIONS = 'translations';

    /** @phpstan-param array<string,string> $suggested */
    public function __construct(private readonly array $suggested = [])
    {
    }

    public function present(string $id): bool
    {
        return array_key_exists($id, $this->suggested);
    }

    public function why(string $id): string
    {
        return $this->suggested[$id] ?? '';
    }
}
