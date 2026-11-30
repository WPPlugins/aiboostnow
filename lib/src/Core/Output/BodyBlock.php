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
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class BodyBlock
{
    public const SLOT_BODY   = 'body.start';
    public const SLOT_FOOTER = 'body.end';

    private SlotRegistry $slots;

    /**
     * @var array<string, list<TextValue|DataValue|null>>
     */
    private array $labels = [self::SLOT_BODY => [], self::SLOT_FOOTER => []];

    private readonly bool $hideComments;

    public function __construct(?SlotRegistry $slots = null, bool $hideComments = false)
    {
        $this->hideComments = $hideComments;
        $this->slots        = $slots ?? new SlotRegistry();
        $this->slots->declareSlot(self::SLOT_BODY);
        $this->slots->declareSlot(self::SLOT_FOOTER);
    }

    public function pushBody(
        TextValue|DataValue|OwnerValue $content,
        TextValue|DataValue|null $label = null,
        string $source = 'core',
        bool $stampable = true
    ): void {
        $this->slots->append(self::SLOT_BODY, $content, $source, $stampable);
        $this->labels[self::SLOT_BODY][] = $label;
    }

    public function pushFooter(
        TextValue|DataValue|OwnerValue $content,
        TextValue|DataValue|null $label = null,
        string $source = 'core',
        bool $stampable = true
    ): void {
        $this->slots->append(self::SLOT_FOOTER, $content, $source, $stampable);
        $this->labels[self::SLOT_FOOTER][] = $label;
    }

    public function hasContent(): bool
    {
        return !$this->slots->isEmpty(self::SLOT_BODY) || !$this->slots->isEmpty(self::SLOT_FOOTER);
    }

    public function renderBody(TextProviderPort $provider): string
    {
        return Marker::assemble($this->segments(self::SLOT_BODY, $provider));
    }

    public function renderFooter(TextProviderPort $provider): string
    {
        return Marker::assemble($this->segments(self::SLOT_FOOTER, $provider));
    }

    /** @phpstan-return list<array{0:string,1:bool}> */
    public function renderBodyParts(TextProviderPort $provider): array
    {
        return Marker::parts($this->segments(self::SLOT_BODY, $provider));
    }

    /** @phpstan-return list<array{0:string,1:bool}> */
    public function renderFooterParts(TextProviderPort $provider): array
    {
        return Marker::parts($this->segments(self::SLOT_FOOTER, $provider));
    }

    /** @phpstan-return list<array{0:string,1:bool,2?:bool}> */
    private function segments(string $slot, TextProviderPort $provider): array
    {
        $entries = $this->slots->entries($slot);
        if ($entries === []) {
            return [];
        }

        /** @var list<array{0:string,1:bool,2?:bool}> $segments */
        $segments = [[$this->hideComments ? Marker::quietStart([]) : Marker::blockStart(), true]];

        foreach ($entries as $i => $entry) {
            $label = $this->labels[$slot][$i] ?? null;
            if (!$this->hideComments && $label !== null) {
                $text = $label instanceof TextValue ? $label->render($provider) : $label->value();
                if ($text !== '') {
                    $segments[] = [Marker::sealComments('<!-- ' . $text . ' -->'), true];
                }
            }
            $segments[] = [Marker::sealComments($entry->render($provider)), $entry->stampable, $entry->isOwners()];
        }

        $segments[] = [$this->hideComments ? Marker::QUIET_END : Marker::blockEnd(), true];

        return $segments;
    }
}
