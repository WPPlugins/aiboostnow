<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Served\CrawlerVerdict;
use AiBoost\V1\Core\Served\RobotsTruth;
use AiBoost\V1\Core\Served\SiteReach;
use AiBoost\V1\Core\Settings\OutputGroups;

defined('ABSPATH') or die;

final class CloudflarePartRow
{
    public const ID = 'crawlers_cloudflare';

    public const MESSAGE_KEY = 'COM_AIBOOST_HEALTH_ROBOTS_CLOUDFLARE_PART_BLOCKS';

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return list<HealthRow>
     */
    public static function rows(Artefact $robots, array $settings, SiteReach $reach): array
    {
        if (!HealthRows::isOn($settings, 'enable_robots') || $reach->robotsUnread() || !$robots->isSeen()) {
            return [];
        }

        $truth = RobotsTruth::fromFile($robots->body());
        if (!$truth->hasManagedBlock()) {
            return [];
        }

        $crawlers = [];
        foreach ($truth->disagreements($settings) as [$verdict]) {
            if ($verdict->cloudflareBlocks) {
                $crawlers[] = $verdict->userAgent;
            }
        }

        return $crawlers === [] ? [] : [new HealthRow(
            self::ID,
            Verdict::WARN,
            (string) OutputGroups::all()['crawlers']['titleKey'],
            self::MESSAGE_KEY,
            ['crawlers' => implode(', ', $crawlers)],
            $truth->cloudflareMarker(),
            $robots->url
        )];
    }

    /**
     * @phpstan-param list<array{0:CrawlerVerdict,1:string}> $disagreements
     * @phpstan-return list<array{0:CrawlerVerdict,1:string}>
     */
    public static function leftForAiBoost(array $disagreements): array
    {
        return array_values(array_filter(
            $disagreements,
            static fn (array $disagreement): bool => !$disagreement[0]->onlyCloudflare
        ));
    }
}
