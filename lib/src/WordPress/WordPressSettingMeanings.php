<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Manifest\Field;
use AiBoost\V1\Core\Manifest\Registry;

defined('ABSPATH') or die;

final class WordPressSettingMeanings
{
    public const TEXT = 'text';

    public const SPACED = 'spaced';

    public const LINES = 'lines';

    public const ADDRESS = 'address';

    public const VERIFICATION_HTML = 'verification-html';

    public const VERIFICATION_TAGS = ['meta' => ['name' => true, 'content' => true, 'property' => true, 'http-equiv' => true]];

    private const ADDRESSES = ['org_url', 'org_map_url', 'social_facebook', 'social_instagram', 'social_youtube', 'social_twitter', 'social_linkedin', 'social_tiktok'];

    private const BY_KEY = ['gsc_additional_html' => self::VERIFICATION_HTML, 'title_separator' => self::SPACED];

    /** @phpstan-return array<string,string> setting key => its meaning, for every setting this edition knows */
    public static function all(): array
    {
        $meanings = [];
        foreach (Registry::all() as $field) {
            $meanings[$field->key] = self::of($field);
        }

        return $meanings;
    }

    public static function of(Field $field): string
    {
        if (isset(self::BY_KEY[$field->key])) {
            return self::BY_KEY[$field->key];
        }
        if (\in_array($field->key, self::ADDRESSES, true) || \in_array($field->type, ['url', 'media'], true)) {
            return self::ADDRESS;
        }

        return \in_array($field->type, ['textarea', 'repeat', 'json'], true) ? self::LINES : self::TEXT;
    }
}
