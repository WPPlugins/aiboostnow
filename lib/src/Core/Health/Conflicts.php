<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Host\HostFacts;
use AiBoost\V1\Core\Output\Marker;
use AiBoost\V1\Core\Served\RobotsTruth;

defined('ABSPATH') or die;

final class Conflicts
{
    /** @phpstan-return array<string,list<array{element:string,nameKey:string}>> */
    public static function writers(): array
    {
        return HostFacts::otherWriters()->writers;
    }

    private const SWITCHES = [
        Artefacts::ROBOTS  => 'enable_robots',
        Artefacts::LLMS    => 'enable_llms',
        Artefacts::SITEMAP => 'enable_sitemap',
    ];

    /**
     * @param array<string,mixed> $settings the owner's blob, for the one thing it
     * @return array<string,bool> artefact => somebody else holds this file
     */
    public static function byArtefact(Artefacts $seen, array $settings): array
    {
        $out = [];
        foreach (array_keys(self::SWITCHES) as $artefact) {
            $out[$artefact] = self::taken($artefact, $seen->get($artefact), $settings);
        }

        return $out;
    }

    /**
     * @return array<string,bool> artefact => the served file carries our mark
     */
    public static function signedByArtefact(Artefacts $seen): array
    {
        $sitemap = $seen->get(Artefacts::SITEMAP);
        $guide   = $seen->get(Artefacts::LLMS);

        return [
            Artefacts::SITEMAP => $sitemap->isSeen() && Marker::signsSitemap($sitemap->body()),
            Artefacts::LLMS    => $guide->isSeen() && Marker::signsGuide($guide->body()),
        ];
    }

    /**
     * @return list<string>
     */
    public static function watchedElements(): array
    {
        $out = [];
        foreach (self::writers() as $writers) {
            foreach ($writers as $writer) {
                $out[] = $writer['element'];
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param list<string> $extensions enabled `#__extensions.element` values
     * @return list<array{artefact:string,extension:string,nameKey:string}>
     */
    public static function contestedForQuestion(array $extensions): array
    {
        return self::contestedByArtefact((array) self::writingOfEnabled($extensions));
    }

    /**
     * @phpstan-param list<string>|null $extensions the enabled extensions among the watched ones, null when they could not be read
     * @phpstan-return array<string,list<string>>|null artefact => the enabled extensions, each artefact asked of them all
     */
    public static function writingOfEnabled(?array $extensions): ?array
    {
        return $extensions === null ? null : array_fill_keys(array_keys(self::writers()), $extensions);
    }

    /**
     * @phpstan-param array<string,list<string>> $writing
     * @phpstan-return array<string,string> artefact => the name key of the writer the host lists for it
     */
    public static function namesByArtefact(array $writing): array
    {
        return array_column(self::contestedByArtefact($writing), 'nameKey', 'artefact');
    }

    /**
     * @phpstan-param array<string,list<string>> $writing
     * @phpstan-return list<array{artefact:string,extension:string,nameKey:string}>
     */
    public static function contestedByArtefact(array $writing): array
    {
        $out = [];
        foreach (array_keys(self::writers()) as $artefact) {
            $writer = self::enabledWriter($artefact, $writing[$artefact] ?? []);
            if ($writer === null) {
                continue;
            }
            $out[] = [
                'artefact'  => $artefact,
                'extension' => $writer['element'],
                'nameKey'   => $writer['nameKey'],
            ];
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function taken(string $artefact, Artefact $file, array $settings): bool
    {
        if (!$file->wasLookedAt() || !self::weWrite($artefact, $settings)) {
            return false;
        }

        return $artefact === Artefacts::ROBOTS
            && $file->isSeen()
            && trim($file->body()) !== ''
            && !RobotsTruth::fromFile($file->body())->hasManagedBlock();
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function weWrite(string $artefact, array $settings): bool
    {
        return HealthRows::isOn($settings, self::SWITCHES[$artefact]);
    }

    /**
     * @param list<string> $extensions
     * @return array{element:string,nameKey:string}|null
     */
    private static function enabledWriter(string $artefact, array $extensions): ?array
    {
        $enabled = array_map('strtolower', $extensions);
        foreach ((self::writers()[$artefact] ?? []) as $candidate) {
            if (\in_array(strtolower($candidate['element']), $enabled, true)) {
                return $candidate;
            }
        }

        return null;
    }
}
