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

final class HeadBlock
{
    public const SLOT_PREFIX = 'head.';

    private SlotRegistry $slots;

    /** @var list<TextValue|DataValue> tags emitted through the CMS's own head streams */
    private array $nativeTags = [];

    /** @var list<array{label:TextValue|DataValue,reason:TextValue|DataValue}> */
    private array $skipped = [];

    private readonly bool $hideComments;

    public function __construct(?SlotRegistry $slots = null, bool $hideComments = false)
    {
        $this->hideComments = $hideComments;
        $this->slots        = $slots ?? new SlotRegistry();
        foreach (Section::order() as $section) {
            $this->slots->declareSlot(self::SLOT_PREFIX . $section->value);
        }
    }

    /**
     * @param string $source    'core', or the contributing add-on's key.
     * @param bool   $stampable may the level-two marker be written into this
     */
    public function pushSection(
        Section $section,
        TextValue|DataValue|OwnerValue $content,
        string $source = 'core',
        bool $stampable = true
    ): void {
        $this->slots->append(self::SLOT_PREFIX . $section->value, $content, $source, $stampable);
    }

    public function noteNative(TextValue|DataValue $name): void
    {
        $this->nativeTags[] = $name;
    }

    public function noteSkip(TextValue|DataValue $label, TextValue|DataValue $reason): void
    {
        $this->skipped[] = ['label' => $label, 'reason' => $reason];
    }

    public function isHideComments(): bool
    {
        return $this->hideComments;
    }

    /** @return list<TextValue|DataValue> */
    public function nativeTags(): array
    {
        return $this->nativeTags;
    }

    /**
     * @return list<string>
     */
    private function nativeTagStrings(TextProviderPort $provider): array
    {
        $out = [];
        foreach ($this->nativeTags as $tag) {
            $value = $tag instanceof TextValue ? $tag->render($provider) : $tag->value();
            if ($value !== '' && !\in_array($value, $out, true)) {
                $out[] = $value;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public function languageKeys(): array
    {
        $keys = [];
        foreach (Section::order() as $section) {
            foreach ($this->slots->entries(self::SLOT_PREFIX . $section->value) as $entry) {
                if ($entry->languageKey() !== '') {
                    $keys[] = $entry->languageKey();
                }
            }
        }

        return array_values(array_unique($keys));
    }

    public function hasContent(): bool
    {
        if ($this->nativeTags !== [] || $this->skipped !== []) {
            return true;
        }
        foreach (Section::order() as $section) {
            if (!$this->slots->isEmpty(self::SLOT_PREFIX . $section->value)) {
                return true;
            }
        }

        return false;
    }

    public function render(TextProviderPort $provider): string
    {
        return Marker::assemble($this->segments($provider));
    }

    /** @phpstan-return list<array{0:string,1:bool}> */
    public function renderParts(TextProviderPort $provider): array
    {
        return Marker::parts($this->segments($provider));
    }

    /** @phpstan-return list<array{0:string,1:bool,2?:bool}> */
    private function segments(TextProviderPort $provider): array
    {
        if (!$this->hasContent()) {
            return [];
        }

        return $this->hideComments ? $this->quietSegments($provider) : $this->verboseSegments($provider);
    }

    /** @phpstan-return list<array{0:string,1:bool,2?:bool}> */
    private function verboseSegments(TextProviderPort $provider): array
    {
        /** @var list<array{0:string,1:bool,2?:bool}> $segments */
        $segments = [[Marker::blockStart(), true]];

        $native = $this->nativeTagStrings($provider);
        if ($native !== []) {
            $segments[] = [Marker::sealComments(Marker::NATIVE_RECORD_OPEN . implode(', ', $native) . ' -->'), true];
        }

        foreach ($this->skipped as $skip) {
            $label  = $skip['label'] instanceof TextValue ? $skip['label']->render($provider) : $skip['label']->value();
            $why    = $skip['reason'] instanceof TextValue ? $skip['reason']->render($provider) : $skip['reason']->value();
            $reason = $why !== '' ? ' — ' . $why : '';
            $segments[] = [Marker::sealComments('<!-- Skipped: ' . $label . $reason . ' -->'), true];
        }

        foreach (Section::order() as $section) {
            $entries = $this->slots->entries(self::SLOT_PREFIX . $section->value);
            if ($entries === []) {
                continue;
            }
            $segments[] = ['', true];
            $segments[] = ['<!-- ' . $section->label() . ' -->', true];
            foreach ($entries as $entry) {
                $segments[] = [Marker::sealComments($entry->render($provider)), $entry->stampable, $entry->isOwners()];
            }
        }

        $segments[] = [Marker::blockEnd(), true];

        return $segments;
    }

    /** @phpstan-return list<array{0:string,1:bool,2?:bool}> */
    private function quietSegments(TextProviderPort $provider): array
    {
        /** @var list<array{0:string,1:bool,2?:bool}> $segments */
        $segments = [];
        foreach (Section::order() as $section) {
            foreach ($this->slots->entries(self::SLOT_PREFIX . $section->value) as $entry) {
                $segments[] = [Marker::sealComments($entry->render($provider)), $entry->stampable, $entry->isOwners()];
            }
        }

        if ($segments === [] && $this->nativeTags === []) {
            return [];
        }

        array_unshift($segments, [Marker::quietStart($this->nativeTagStrings($provider)), true]);
        $segments[] = [Marker::QUIET_END, true];

        return $segments;
    }
}
