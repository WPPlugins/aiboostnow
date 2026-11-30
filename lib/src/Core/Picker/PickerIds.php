<?php

/**
 * @package     AiBoost\V1\Core\Picker
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Picker;

defined('ABSPATH') or die;

final class PickerIds
{
    /** @phpstan-return list<int> */
    public static function from(string $stored): array
    {
        $decoded = json_decode($stored, true);
        $values  = \is_array($decoded) ? $decoded : explode(',', $stored);

        $ids = [];
        foreach ($values as $value) {
            if (\is_array($value)) {
                $value = $value['id'] ?? null;
            }
            if (!is_scalar($value)) {
                continue;
            }
            $id = (int) trim((string) $value);
            if ($id > 0 && !\in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
