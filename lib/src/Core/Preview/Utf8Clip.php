<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

defined('ABSPATH') or die;

final class Utf8Clip
{
    public static function to(string $value, int $max): string
    {
        if (\strlen($value) <= $max) {
            return $value;
        }

        $cut = substr($value, 0, $max);
        for ($i = 0; $i < 4; $i++) {
            if ($cut === '' || preg_match('//u', $cut) === 1) {
                return $cut;
            }
            $cut = substr($cut, 0, -1);
        }

        return '';
    }
}
