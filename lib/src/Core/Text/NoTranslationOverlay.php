<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

final class NoTranslationOverlay implements TranslationOverlayPort
{
    public function overlay(string $kind, int $id, string $field, string $language): ?string
    {
        return null;
    }
}
