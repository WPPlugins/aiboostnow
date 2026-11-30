<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

final class SiteOwnerText implements OwnerTextPort
{
    /** @param array<string,mixed> $settings */
    public function __construct(
        private readonly array $settings,
        private readonly ?OwnerTextPort $overlay = null
    ) {
    }

    public function forField(string $settingKey): ?OwnerValue
    {
        $translated = $this->overlay?->forField($settingKey);
        if ($translated !== null) {
            return $translated;
        }

        $raw = $this->settings[$settingKey] ?? '';

        if (!\is_string($raw)) {
            return null;
        }

        return OwnerValue::orNull($settingKey, trim($raw));
    }
}
