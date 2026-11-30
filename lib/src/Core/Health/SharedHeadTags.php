<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Page\HeadFacts;

defined('ABSPATH') or die;

final class SharedHeadTags
{
    public const NAMED = 'COM_AIBOOST_HEALTH_HEAD_TAG_SHARED_NAMED';

    public const UNNAMED = 'COM_AIBOOST_HEALTH_HEAD_TAG_SHARED_UNNAMED';

    private const TAGS = ['description', 'robots'];

    /** @phpstan-param array<string,mixed> $settings */
    public static function row(string $group, string $title, Artefacts $seen, array $settings, string $listed = ''): ?HealthRow
    {
        if (!HealthRows::isOn($settings, 'enable_titles')) {
            return null;
        }

        foreach ($seen->pagesRead() as $page) {
            foreach (self::TAGS as $tag) {
                $contents = HeadFacts::metaContents($page->body(), $tag);
                if (\count($contents) < 2) {
                    continue;
                }

                [$sentence, $params] = WriterMarks::sentence($listed, self::UNNAMED, self::NAMED, ['count' => (string) \count($contents), 'tag' => $tag]);

                return new HealthRow($group, Verdict::WARN, $title, $sentence, $params, PageWriters::snippet($contents[1]), $page->url);
            }
        }

        return null;
    }
}
