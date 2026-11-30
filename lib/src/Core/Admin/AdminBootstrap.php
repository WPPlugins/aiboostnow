<?php

/**
 * @package     AiBoost\V1\Core\Admin
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Admin;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Extensions\ExtensionCatalogue;
use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Health\HealthLastRunPort;
use AiBoost\V1\Core\Hold\HoldSource;
use AiBoost\V1\Core\Manifest\Field;
use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Served\RobotsTxt;
use AiBoost\V1\Core\Served\SiteFilesPort;
use AiBoost\V1\Core\Settings\AiSearchSwitchOnPolicy;
use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Settings\SettingsRead;

defined('ABSPATH') or die;

final class AdminBootstrap
{
    public const PER_REQUEST = 'per-request';

    public const VERSION_STATIC = 'version-static';

    public const CORE_TAB = 'core';

    public const SECTION_SIDES = [
        'baseUrl'               => self::PER_REQUEST,
        'csrf'                  => self::PER_REQUEST,
        'version'               => self::PER_REQUEST,
        'settingsState'         => self::PER_REQUEST,
        'settingsUnreadable'    => self::PER_REQUEST,
        'outputSilenced'        => self::PER_REQUEST,
        'robotsWritable'        => self::PER_REQUEST,
        'robotsSwitchedOn'      => self::PER_REQUEST,
        'siteReach'             => self::PER_REQUEST,
        'canEditCode'           => self::PER_REQUEST,
        'ownerCodeElsewhere'    => self::PER_REQUEST,
        'settings'              => self::PER_REQUEST,
        'healthLastRun'         => self::PER_REQUEST,
        'holdOpens'             => self::PER_REQUEST,
        'extensions'            => self::PER_REQUEST,
        'contentLanguages'      => self::PER_REQUEST,
        'extensionEndpoints'    => self::PER_REQUEST,
        'extensionSwitches'     => self::PER_REQUEST,
        'offeredLanguages'      => self::PER_REQUEST,
        'languagesScreen'       => self::PER_REQUEST,
        'holdStanding'          => self::PER_REQUEST,
        'adminId'               => self::PER_REQUEST,
        'customFields'          => self::PER_REQUEST,
        'mediaFields'           => self::PER_REQUEST,
        'stringOverrides'       => self::PER_REQUEST,
        'bootFileMissingNotice' => self::PER_REQUEST,
        'siteRoot'              => self::PER_REQUEST,
        'bootFileLoaded'        => self::VERSION_STATIC,
        'manifest'              => self::VERSION_STATIC,
        'coreDefaults'          => self::VERSION_STATIC,
        'displacedBy'           => self::VERSION_STATIC,
        'templateTokens'        => self::VERSION_STATIC,
        'crawlers'              => self::VERSION_STATIC,
        'businessTypes'         => self::VERSION_STATIC,
        'strings'               => self::VERSION_STATIC,
        'activationOff'         => self::VERSION_STATIC,
    ];

    public const CMS_SECTIONS = [
        'baseUrl',
        'csrf',
        'version',
        'siteReach',
        'canEditCode',
        'contentLanguages',
        'offeredLanguages',
        'languagesScreen',
        'adminId',
        'customFields',
        'mediaFields',
        'stringOverrides',
        'bootFileMissingNotice',
        'siteRoot',
    ];

    /**
     * @phpstan-param array<string,mixed> $fromTheCms each of CMS_SECTIONS, answered by the CMS that draws the page
     * @phpstan-return array<string,mixed> the per-request sections, in SECTION_SIDES order
     */
    public static function build(
        SettingsRead $read,
        SiteFilesPort $siteFiles,
        HealthLastRunPort $healthLastRun,
        ?HoldSource $hold,
        string $now,
        array $fromTheCms
    ): array {
        $missing = array_values(array_diff(self::CMS_SECTIONS, array_keys($fromTheCms)));
        $foreign = array_values(array_diff(array_keys($fromTheCms), self::CMS_SECTIONS));
        if ($missing !== [] || $foreign !== []) {
            throw new \LogicException(sprintf(
                'the CMS answers %s and only those; it left out [%s] and answered [%s]',
                implode(', ', self::CMS_SECTIONS),
                implode(', ', $missing),
                implode(', ', $foreign)
            ));
        }

        $fromCore = [
            'settingsState'      => self::stateName($read),
            'settingsUnreadable' => $read->state() === SettingsRead::UNREADABLE,
            'outputSilenced'     => MasterSwitch::isSilent($read->settings()),
            'robotsWritable'     => $siteFiles->isWritable(RobotsTxt::NAME),
            'robotsSwitchedOn'   => AiSearchSwitchOnPolicy::switchedOnByAiBoost($read->settings()),
            'settings'           => self::storedValues($read),
            'healthLastRun'      => (new HealthLastRun($healthLastRun))->read(),
            'extensions'         => self::extensions($read->settings(), $hold?->opens() ?? false),
            'extensionEndpoints' => ExtensionCatalogue::endpoints(static fn (string $class): bool => class_exists($class)),
            'extensionSwitches'  => ExtensionCatalogue::switches(),
            ...($hold?->bootFields($now) ?? []),
            ...self::fromTheTrees(),
        ];

        $out = [];
        foreach (self::SECTION_SIDES as $key => $side) {
            if ($side === self::PER_REQUEST && (\array_key_exists($key, $fromCore) || \array_key_exists($key, $fromTheCms))) {
                $out[$key] = \array_key_exists($key, $fromCore) ? $fromCore[$key] : $fromTheCms[$key];
            }
        }

        return $out;
    }

    /** @phpstan-return array<string,mixed> what the built trees add now, each a per-request section of SECTION_SIDES */
    private static function fromTheTrees(): array
    {
        $added = [];
        foreach (BuiltTrees::answering(AdminBootTree::class) as $tree) {
            foreach ($tree->adminBoot() as $key => $value) {
                if ((self::SECTION_SIDES[$key] ?? '') !== self::PER_REQUEST) {
                    throw new \LogicException(sprintf('a tree adds %s to the admin\'s boot, which SECTION_SIDES does not name per request', $key));
                }
                $added[$key] = $value;
            }
        }

        return $added;
    }

    /**
     * @phpstan-param array<string,mixed> $stored
     * @phpstan-return array<string,array{built:bool,switchedOn:bool,allowed:bool}>
     */
    public static function extensions(array $stored, bool $allowed): array
    {
        return ExtensionCatalogue::states($stored, $allowed, static fn (string $class): bool => class_exists($class));
    }

    /** @phpstan-return array<string,string> */
    public static function storedValues(SettingsRead $read): array
    {
        $stored = $read->settings();
        $out    = [];

        foreach (self::carriedFields() as $field) {
            $key = $field->key;
            if (\array_key_exists($key, $stored) && is_scalar($stored[$key])) {
                $out[$key] = (string) $stored[$key];
            }
        }

        return $out;
    }

    /** @phpstan-return array<string,string> */
    public static function coreDefaults(): array
    {
        $out = [];
        foreach (self::coreFields() as $field) {
            $out[$field->key] = (string) $field->default;
        }

        return $out;
    }

    /** @phpstan-return list<Field> */
    private static function carriedFields(): array
    {
        $fields = [];
        foreach (Screens::screens() as $screen) {
            $fields = array_merge($fields, Screens::fields($screen));
        }

        return array_merge($fields, self::coreFields());
    }

    /** @phpstan-return list<Field> */
    private static function coreFields(): array
    {
        return array_values(array_filter(
            Registry::all(),
            static fn (Field $field): bool => $field->tab === self::CORE_TAB
        ));
    }

    private static function stateName(SettingsRead $read): string
    {
        return match ($read->state()) {
            SettingsRead::OK         => 'ok',
            SettingsRead::NOT_STORED => 'not_stored',
            default                  => 'unreadable',
        };
    }
}
