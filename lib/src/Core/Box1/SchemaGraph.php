<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class SchemaGraph
{
    public const CONTEXT = 'https://schema.org';

    public const SLOT_BUSINESS   = 'business';
    public const SLOT_WEBSITE    = 'website';
    public const SLOT_WEBPAGE    = 'webpage';
    public const SLOT_ARTICLE    = 'article';
    public const SLOT_BREADCRUMB = 'breadcrumb';

    /**
     * @return list<string>
     */
    public static function coreSlots(): array
    {
        return [
            self::SLOT_BUSINESS, self::SLOT_WEBSITE, self::SLOT_WEBPAGE,
            self::SLOT_ARTICLE, self::SLOT_BREADCRUMB,
        ];
    }

    /**
     * @return array<string, list<string>> slot => accepted types, [] meaning "ask BusinessTypes"
     */
    public static function slotTypes(): array
    {
        return [
            self::SLOT_BUSINESS   => [],
            self::SLOT_WEBSITE    => ['WebSite'],
            self::SLOT_WEBPAGE    => ['WebPage'],
            self::SLOT_ARTICLE    => ['Article', 'BlogPosting'],
            self::SLOT_BREADCRUMB => ['BreadcrumbList'],
        ];
    }

    public static function slotAccepts(string $slot, SchemaNode $node): bool
    {
        $accepted = self::slotTypes()[trim($slot)] ?? null;
        if ($accepted === null) {
            return false;
        }
        if ($accepted === []) {
            return \in_array($node->type(), BusinessTypes::all(), true);
        }

        return \in_array($node->type(), $accepted, true);
    }

    /** @var array<string, array{node:SchemaNode, source:string}> core slot => its occupant */
    private array $core = [];

    /** @var list<array{node:SchemaNode, source:string}> everything appended beside the core nodes */
    private array $extra = [];

    private string $encodeError = '';

    public const CORE_SOURCE = 'core';

    /**
     * @param string $source must be {@see CORE_SOURCE}
     * @return bool true when the slot was filled; false when it was already
     * @throws \DomainException on an undeclared slot, or a non-core caller
     */
    public function fillCore(string $slot, SchemaNode $node, string $source): bool
    {
        $slot = trim($slot);
        if (!\in_array($slot, self::coreSlots(), true)) {
            throw new \DomainException('Undeclared schema node slot: ' . $slot);
        }
        if (trim($source) !== self::CORE_SOURCE) {
            throw new \DomainException(
                'Only the core may fill a core schema node slot; "' . trim($source)
                . '" must use append(). One box, one owner.'
            );
        }
        if (!self::slotAccepts($slot, $node)) {
            throw new \DomainException(
                'The "' . $slot . '" core slot does not hold a ' . $node->type()
                . '. A core slot is a named position with a meaning, not a container.'
            );
        }
        if ($node->isEmpty() || $node->isReference()) {
            return false;
        }
        if (isset($this->core[$slot])) {
            return false;
        }

        if ($this->hasId($node->id(), self::CORE_SOURCE)) {
            return false;
        }

        $this->core[$slot] = ['node' => $node, 'source' => trim($source)];

        return true;
    }

    /**
     * @return bool true when the node joined the graph; false when it was empty
     */
    public function append(SchemaNode $node, string $source): bool
    {
        $source = trim($source);
        if ($source === '') {
            throw new \InvalidArgumentException('A schema contribution must name its source.');
        }
        if ($node->isEmpty() || $node->isReference()) {
            return false;
        }

        if ($source !== self::CORE_SOURCE) {
            foreach ($node->allIds() as $id) {
                if (NodeIds::isReserved($id) || $this->hasId($id, $source)) {
                    return false;
                }
            }
        } elseif ($this->hasId($node->id(), $source)) {
            return false;
        }

        $this->extra[] = ['node' => $node, 'source' => $source];

        return true;
    }

    public function isCoreSlotFilled(string $slot): bool
    {
        return isset($this->core[trim($slot)]);
    }

    public function nodes(): array
    {
        $out = [];
        foreach (self::coreSlots() as $slot) {
            if (isset($this->core[$slot])) {
                $out[] = $this->core[$slot]['node'];
            }
        }
        foreach ($this->extra as $entry) {
            $out[] = $entry['node'];
        }

        return $out;
    }

    /**
     * @return list<array{type:string,id:string,source:string}>
     */
    public function attribution(): array
    {
        $out = [];
        foreach (self::coreSlots() as $slot) {
            if (isset($this->core[$slot])) {
                $out[] = [
                    'type'   => $this->core[$slot]['node']->type(),
                    'id'     => $this->core[$slot]['node']->id(),
                    'source' => $this->core[$slot]['source'],
                ];
            }
        }
        foreach ($this->extra as $entry) {
            $out[] = [
                'type'   => $entry['node']->type(),
                'id'     => $entry['node']->id(),
                'source' => $entry['source'],
            ];
        }

        return $out;
    }

    public function isEmpty(): bool
    {
        return $this->core === [] && $this->extra === [];
    }

    public function languageKeys(): array
    {
        $keys = [];
        foreach ($this->nodes() as $node) {
            $keys = [...$keys, ...$node->languageKeys()];
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return list<array{0:string,1:string}>
     */
    public function humanValues(TextProviderPort $provider): array
    {
        $out = [];
        foreach ($this->nodes() as $node) {
            $out = [...$out, ...$node->humanValues($provider)];
        }

        return $out;
    }

    public function toJson(TextProviderPort $provider): string
    {
        if ($this->isEmpty()) {
            return '';
        }

        $graph = [];
        foreach ($this->nodes() as $node) {
            $graph[] = $node->toArray($provider);
        }

        $payload = [
            '@context' => self::CONTEXT,
            '@graph'   => $graph,
        ];

        $json = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
            | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR
        );

        if ($json === false) {
            $this->encodeError = json_last_error_msg();

            return '';
        }
        $this->encodeError = '';

        return $json;
    }

    public function encodeError(): string
    {
        return $this->encodeError;
    }

    /**
     * @param string $asking the source asking. A NON-CORE caller is checked
     */
    private function hasId(string $id, string $asking): bool
    {
        if (trim($id) === '') {
            return false;
        }
        foreach ($this->nodes() as $node) {
            if ($node->id() === $id) {
                return true;
            }
            if ($asking !== self::CORE_SOURCE && \in_array($id, $node->allIds(), true)) {
                return true;
            }
        }

        return false;
    }
}
