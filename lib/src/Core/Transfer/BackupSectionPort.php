<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

#[ExtensionSlot('backup_section', ExtensionSlots::APPEND)]
interface BackupSectionPort
{
    /** @phpstan-return array<mixed> */
    public function section(): array;

    /** @phpstan-param array<mixed> $section */
    public function takes(array $section): int;

    /**
     * @phpstan-param array<mixed> $section
     * @phpstan-return array<string,mixed>
     */
    public function preview(array $section, string $mode): array;

    /**
     * @phpstan-param array<mixed> $section
     * @phpstan-return array{answer:array<string,mixed>,record:array<string,mixed>}
     */
    public function handBack(array $section, string $mode): array;

    public function portable(): bool;
}
