<?php

/**
 * @package     AiBoost\V1\Core\Admin
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Admin;

use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Manifest\Field;
use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Settings\IndexNowSwitchOnPolicy;
use AiBoost\V1\Core\Settings\SettingsUpdate;
use AiBoost\V1\Core\Settings\SettingsWritePort;
use AiBoost\V1\Core\Settings\StoredSettings;

defined('ABSPATH') or die;

final class SettingsWriter
{
    public function __construct(private readonly SettingsWritePort $write)
    {
    }

    /**
     * @param StoredSettings      $asRead    the row THIS request decided from
     * @param array<string,mixed> $submitted raw POST values, key => value
     * @param list<string>        $owned     the keys the submitting screen owns
     * @return list<string> the keys that were actually written, for the caller to report
     * @throws \AiBoost\V1\Core\Settings\SettingsRaceLostException
     */
    public function save(StoredSettings $asRead, array $submitted, array $owned): array
    {
        $changed = [];

        foreach ($owned as $key) {
            $field = Registry::find($key);
            if ($field === null || !\array_key_exists($key, $submitted)) {
                continue;
            }

            $value = $submitted[$key];
            if (\is_array($value)) {
                $value = implode(',', array_filter(
                    array_map(
                        static fn ($item): string => is_scalar($item) ? trim((string) $item) : '',
                        $value
                    ),
                    static fn (string $item): bool => $item !== ''
                ));
            }

            if ($field->refuses((string) $value)) {
                continue;
            }

            $changed[$key] = Hold::keepsAsWritten($field, (string) $value) ? (string) $value : $field->coerce((string) $value);
        }

        $changed = IndexNowSwitchOnPolicy::keyed($asRead->settings(), $changed);

        (new SettingsUpdate($this->write))->apply($asRead, $changed);

        return array_keys($changed);
    }

    public static function isJsonValueValid(string $value): bool
    {
        return Field::acceptsJsonValue($value);
    }
}
