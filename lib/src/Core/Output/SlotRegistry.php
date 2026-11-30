<?php

/**
 * @package     AiBoost\V1\Core\Output
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Output;

use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerValue;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class SlotRegistry
{
    /** @var array<string, list<SlotEntry>> */
    private array $slots = [];

    /** @var list<string> slot names the core has declared */
    private array $declared = [];

    public function declareSlot(string $slot): void
    {
        $slot = trim($slot);
        if ($slot === '' || \in_array($slot, $this->declared, true)) {
            return;
        }
        $this->declared[] = $slot;
    }

    /** @return list<string> */
    public function declaredSlots(): array
    {
        return $this->declared;
    }

    public function isDeclared(string $slot): bool
    {
        return \in_array(trim($slot), $this->declared, true);
    }

    /**
     * @param string $source    who is contributing — 'core', or an add-on's key.
     * @param bool   $stampable may the level-two marker be written into this
     * @throws \DomainException on an undeclared slot
     */
    public function append(string $slot, TextValue|DataValue|OwnerValue $content, string $source, bool $stampable = true): void
    {
        $slot = trim($slot);
        if (!$this->isDeclared($slot)) {
            throw new \DomainException('Undeclared output slot: ' . $slot);
        }
        if (trim($source) === '') {
            throw new \InvalidArgumentException('An output contribution must name its source.');
        }

        $this->slots[$slot][] = new SlotEntry($slot, $content, trim($source), $stampable);
    }

    /**
     * @return bool true when this caller won the slot, false when someone was
     * @throws \DomainException on an undeclared slot
     */
    public function fill(string $slot, TextValue|DataValue|OwnerValue $content, string $source, bool $stampable = true): bool
    {
        $slot = trim($slot);
        if (!$this->isDeclared($slot)) {
            throw new \DomainException('Undeclared output slot: ' . $slot);
        }
        if ($this->entries($slot) !== []) {
            return false;
        }
        $this->append($slot, $content, $source, $stampable);

        return true;
    }

    /** @return list<SlotEntry> */
    public function entries(string $slot): array
    {
        return $this->slots[trim($slot)] ?? [];
    }

    public function isEmpty(string $slot): bool
    {
        return $this->entries($slot) === [];
    }
}
