<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Box0\TemplateResolver;
use AiBoost\V1\Core\Box0\TemplateTokens;

defined('ABSPATH') or die;

final class RetiredTemplateKeyPolicy
{
    /** @var list<string> */
    public const RETIRED = [TemplateTokens::TITLE_PREFIX, TemplateTokens::META_DESC_PREFIX];

    public static function apply(array $settings): array
    {
        foreach (self::RETIRED as $prefix) {
            if (!\array_key_exists($prefix, $settings)) {
                continue;
            }

            $legacy = \is_string($settings[$prefix]) ? $settings[$prefix] : '';
            unset($settings[$prefix]);

            if (trim($legacy) === '') {
                continue;
            }

            $defaultKey = $prefix . '_' . TemplateResolver::FALLBACK_TYPE;
            if (self::isEmpty($settings, $defaultKey)) {
                $settings[$defaultKey] = $legacy;
            }
        }

        return $settings;
    }

    private static function isEmpty(array $settings, string $key): bool
    {
        $value = $settings[$key] ?? '';

        return !\is_string($value) || trim($value) === '';
    }
}
