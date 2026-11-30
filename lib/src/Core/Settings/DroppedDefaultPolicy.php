<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

use AiBoost\V1\Core\Served\CrawlerCatalogue;
use AiBoost\V1\Core\Served\RobotsTxt;

defined('ABSPATH') or die;

final class DroppedDefaultPolicy
{
    public const FIELD = 'robots_default_policy';

    /** @var array<string,string> */
    private const FAMILY_FIELDS = [
        'robots_bot_rules'     => CrawlerCatalogue::FAMILY_AI,
        'robots_scraper_rules' => CrawlerCatalogue::FAMILY_SCRAPER,
    ];

    public static function applies(array $settings): bool
    {
        return \array_key_exists(self::FIELD, $settings);
    }

    public static function apply(array $settings): array
    {
        if (!self::applies($settings)) {
            return $settings;
        }

        $policy = self::policy($settings);
        $chosen = RobotsTxt::chosenRules($settings);

        foreach (self::FAMILY_FIELDS as $field => $family) {
            $answers = [];
            foreach (CrawlerCatalogue::family($family) as $crawler) {
                $answers[$crawler->id] = $chosen[$crawler->id] ?? $policy;
            }
            $settings[$field] = (string) json_encode($answers, JSON_UNESCAPED_SLASHES);
        }

        unset($settings[self::FIELD]);

        return $settings;
    }

    private static function policy(array $settings): string
    {
        $value = $settings[self::FIELD] ?? '';
        $value = \is_string($value) ? strtolower(trim($value)) : '';

        return $value === RobotsTxt::BLOCK || $value === 'disallow' ? RobotsTxt::BLOCK : RobotsTxt::ALLOW;
    }
}
