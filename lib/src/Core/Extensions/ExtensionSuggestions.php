<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

final class ExtensionSuggestions
{
    public const HREF = '#/extensions';

    public static function rowId(string $id): string
    {
        return 'extension_' . $id;
    }

    public static function messageKey(string $id, string $why = ''): string
    {
        return 'COM_AIBOOST_HEALTH_EXTENSION_' . strtoupper($id) . ($why === '' ? '' : '_' . strtoupper($why)) . '_SUGGESTED';
    }

    /** @phpstan-return list<string> */
    public static function messageKeys(): array
    {
        $reasons = [];
        foreach (ExtensionCatalogue::all() as $extension) {
            foreach ($extension->reasons as $why) {
                $reasons[] = self::messageKey($extension->id, $why);
            }
        }

        return [...array_map(static fn (string $id): string => self::messageKey($id), ExtensionCatalogue::ids()), ...$reasons];
    }
}
