<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

use AiBoost\V1\Core\Extensions\ExtensionSlots;

defined('ABSPATH') or die;

final class BackupSections
{
    /** @phpstan-return array<string,array<mixed>> */
    public static function of(ExtensionSlots $slots): array
    {
        $sections = [];
        foreach ($slots->ports(BackupSectionPort::class) as $id => $port) {
            $section = $port->section();
            if ($section !== []) {
                $sections[$id] = $section;
            }
        }

        return $sections;
    }

    /**
     * @phpstan-param array<string,array<mixed>> $sections
     * @phpstan-return list<string>
     */
    public static function handBack(ExtensionSlots $slots, array $sections, string $mode): array
    {
        $handed = [];
        foreach ($slots->ports(BackupSectionPort::class) as $id => $port) {
            if (!isset($sections[$id])) {
                continue;
            }
            $port->handBack($sections[$id], $mode);
            $handed[] = $id;
        }

        return $handed;
    }

    /** @phpstan-return array<string,array<mixed>> */
    public static function ofGroups(ExtensionSlots $slots): array
    {
        $sections = [];
        foreach ($slots->ports(BackupSectionPort::class) as $id => $port) {
            $sections[$id] = $port->section();
        }

        return $sections;
    }

    /**
     * @phpstan-param array<string,array<mixed>> $sections
     * @phpstan-return array<string,array<string,mixed>>
     */
    public static function preview(ExtensionSlots $slots, array $sections, string $mode): array
    {
        $previews = [];
        foreach ($slots->ports(BackupSectionPort::class) as $id => $port) {
            $previews[$id] = $port->preview($sections[$id] ?? [], $mode);
        }

        return $previews;
    }

    /**
     * @phpstan-param array<string,array<mixed>> $sections
     * @phpstan-return array{answer:array<string,mixed>,record:array<string,mixed>}
     */
    public static function handBackGroups(ExtensionSlots $slots, array $sections, string $mode): array
    {
        $handed = ['answer' => [], 'record' => []];
        foreach ($slots->ports(BackupSectionPort::class) as $id => $port) {
            $answer           = $port->handBack($sections[$id] ?? [], $mode);
            $handed['answer'] += $answer['answer'];
            $handed['record'] += $answer['record'];
        }

        return $handed;
    }
}
