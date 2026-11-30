<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

final class SettingsDefaults
{
    /** @var array<string,string>|null */
    private ?array $map = null;

    /**
     * @return array<string,string>
     */
    public function map(): array
    {
        if ($this->map !== null) {
            return $this->map;
        }

        $out = [];
        foreach (Registry::all() as $field) {
            if ($field->hasAnswerDefault()) {
                $out[$field->key] = $field->default;
            }
        }

        return $this->map = $out;
    }

    /**
     * @param  array<string,mixed> $stored
     * @return array<string,mixed>
     */
    public function apply(array $stored): array
    {
        foreach ($this->map() as $key => $default) {
            if (!\array_key_exists($key, $stored)) {
                $stored[$key] = $default;
            }
        }

        return $stored;
    }
}
