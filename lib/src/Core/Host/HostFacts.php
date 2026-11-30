<?php

/**
 * @package     AiBoost\V1\Core\Host
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Host;

use AiBoost\V1\Core\Health\HostWriters;

defined('ABSPATH') or die;

final class HostFacts
{
    private static ?self $said = null;

    /**
     * @phpstan-param list<HostTrait> $traits
     */
    private function __construct(
        public readonly string $productName,
        public readonly string $cmsName,
        public readonly AddressWords $addressWords,
        public readonly HostWriters $otherWriters,
        public readonly array $traits,
        public readonly SigningNames $signingNames
    ) {
    }

    /**
     * @phpstan-param list<HostTrait> $traits
     */
    public static function say(
        string $productName,
        string $cmsName,
        AddressWords $addressWords = new AddressWords(),
        HostWriters $otherWriters = new HostWriters(),
        array $traits = [],
        ?SigningNames $signingNames = null
    ): void {
        self::$said = new self(
            $productName,
            $cmsName,
            $addressWords,
            $otherWriters,
            array_values($traits),
            $signingNames ?? new SigningNames($productName)
        );
    }

    public static function productName(): string
    {
        return self::said()->productName;
    }

    public static function signingName(): string
    {
        return self::said()->signingNames->own;
    }

    /** @phpstan-return list<string> */
    public static function siblingSigningNames(): array
    {
        return self::said()->signingNames->siblings;
    }

    public static function cmsName(): string
    {
        return self::said()->cmsName;
    }

    public static function addressWords(): AddressWords
    {
        return self::said()->addressWords;
    }

    public static function otherWriters(): HostWriters
    {
        return self::said()->otherWriters;
    }

    /** @phpstan-return list<string> the name keys the host gives the other writers, none before the host has said them */
    public static function writerNameKeys(): array
    {
        if (self::$said === null) {
            return [];
        }
        $keys = [];
        foreach (array_merge(array_values(self::$said->otherWriters->writers), array_values(self::$said->otherWriters->marks)) as $writers) {
            foreach ($writers as $writer) {
                $keys[] = $writer['nameKey'];
            }
        }

        return array_values(array_unique($keys));
    }

    /** @phpstan-return list<HostTrait> */
    public static function traits(): array
    {
        return self::$said === null ? [] : self::$said->traits;
    }

    private static function said(): self
    {
        return self::$said ?? throw new \LogicException(
            'The host has not said what it is: call HostFacts::say() where the host builds the request.'
        );
    }
}
