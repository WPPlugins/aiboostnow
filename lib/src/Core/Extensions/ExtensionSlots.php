<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

use AiBoost\V1\Core\Text\NoTranslationOverlay;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\SiteOwnerText;
use AiBoost\V1\Core\Text\TranslationOverlayPort;

defined('ABSPATH') or die;

final class ExtensionSlots
{
    public const FILL = 'fill';

    public const APPEND = 'append';

    /** @var array<class-string,list<array{binding:object,source:string}>> */
    private array $slots = [];

    /** @var list<array{slot:string,kept:string,refused:string}> */
    private array $refused = [];

    /** @phpstan-param class-string $port */
    public function fill(string $port, object $binding, string $source): bool
    {
        [$slot, $source] = $this->checked($port, self::FILL, $binding, $source);

        $held = $this->slots[$port][0] ?? null;
        if ($held !== null) {
            $this->refused[] = ['slot' => $slot, 'kept' => $held['source'], 'refused' => $source];

            return false;
        }

        $this->slots[$port][] = ['binding' => $binding, 'source' => $source];

        return true;
    }

    /** @phpstan-param class-string $port */
    public function append(string $port, object $binding, string $source): void
    {
        [, $source] = $this->checked($port, self::APPEND, $binding, $source);

        $this->slots[$port][] = ['binding' => $binding, 'source' => $source];
    }

    /**
     * @phpstan-param class-string $port
     * @phpstan-return list<object>
     */
    public function entries(string $port): array
    {
        return array_map(static fn (array $entry): object => $entry['binding'], $this->slots[$port] ?? []);
    }

    /**
     * @phpstan-param class-string $port
     * @phpstan-return array<string,object>
     */
    public function bySource(string $port): array
    {
        $out = [];
        foreach ($this->slots[$port] ?? [] as $entry) {
            $out[$entry['source']] ??= $entry['binding'];
        }

        return $out;
    }

    /** @phpstan-param class-string $port */
    public function isEmpty(string $port): bool
    {
        return ($this->slots[$port] ?? []) === [];
    }

    /** @phpstan-return list<array{slot:string,kept:string,refused:string}> */
    public function refusals(): array
    {
        return $this->refused;
    }

    /**
     * @phpstan-template T of object
     * @phpstan-param class-string<T> $port
     * @phpstan-return array<string,T>
     */
    public function ports(string $port): array
    {
        if (ExtensionSlot::of($port) === null) {
            throw new \DomainException('No extension slot takes a ' . $port . '.');
        }

        /** @var array<string,T> */
        return $this->bySource($port);
    }

    /** @phpstan-param array<string,mixed> $settings */
    public function ownerText(array $settings): OwnerTextPort
    {
        return new SiteOwnerText($settings, array_values($this->ports(OwnerTextPort::class))[0] ?? null);
    }

    public function contentRow(): TranslationOverlayPort
    {
        return array_values($this->ports(TranslationOverlayPort::class))[0] ?? new NoTranslationOverlay();
    }

    /** @phpstan-return array{0:string,1:string} */
    private function checked(string $port, string $verb, object $binding, string $source): array
    {
        $declared = ExtensionSlot::of($port);
        if ($declared === null) {
            throw new \DomainException('Undeclared extension slot: ' . $port);
        }
        if ($declared->verb !== $verb) {
            throw new \DomainException('The ' . $declared->name . ' slot takes ' . $declared->verb . ', not ' . $verb . '.');
        }
        if (!$binding instanceof $port) {
            throw new \InvalidArgumentException('The ' . $declared->name . ' slot takes a ' . $port . '.');
        }
        $source = trim($source);
        if ($source === '') {
            throw new \InvalidArgumentException('A contribution to an extension slot must name its source.');
        }

        return [$declared->name, $source];
    }
}
