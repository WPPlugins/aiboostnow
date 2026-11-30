<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

defined('ABSPATH') or die;

final class PageTitleAffix
{
    public const SENTINEL = "\u{E000}";

    public static function strip(string $title, string $affixShape): string
    {
        if ($title === '') {
            return $title;
        }

        $at = strpos($affixShape, self::SENTINEL);
        if ($at === false) {
            return $title;
        }

        $prefix = substr($affixShape, 0, $at);
        $suffix = substr($affixShape, $at + \strlen(self::SENTINEL));

        $stripped = $title;

        if ($prefix !== '' && str_starts_with($stripped, $prefix)) {
            $stripped = substr($stripped, \strlen($prefix));
        }

        if ($suffix !== '' && str_ends_with($stripped, $suffix)) {
            $stripped = substr($stripped, 0, -\strlen($suffix));
        }

        return trim($stripped) === '' ? $title : $stripped;
    }
}
