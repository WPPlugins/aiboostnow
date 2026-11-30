<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Preview\PreviewSite;
use AiBoost\V1\Core\Served\CrawlerVerdict;
use AiBoost\V1\Core\Served\ManagedBlock;
use AiBoost\V1\Core\Served\RobotsTruth;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PreviewRobots implements TaskHandler
{
    public function __construct(private readonly PreviewSite $site)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $settings = $this->site->settings();

        $body = $this->site->publisher()->compose($settings);

        $truth = $body === null || $body === '' ? RobotsTruth::notServed() : RobotsTruth::fromFile($body);
        $ours  = $body === null ? '' : (string) ManagedBlock::ours($body);

        return [
            'ok'       => true,
            'served'   => $truth->isServed(),
            'body'     => (string) $body,
            'bytes'    => \strlen($ours),
            'lines'    => $ours === '' ? 0 : \count(preg_split('/\r\n|\r|\n/', $ours) ?: []),
            'managed'  => $truth->hasManagedBlock(),
            'sitemaps' => RobotsTruth::fromFile($ours)->sitemaps(),
            'agents'   => self::agents($ours),
            'issues'   => self::robotsIssues($truth, $settings),
            'reach'    => $this->site->reach()->toArray(),
        ];
    }

    /**
     * @phpstan-return list<string>
     */
    private static function agents(string $body): array
    {
        preg_match_all('/^\s*user-agent\s*:\s*(.+?)\s*$/mi', $body, $found);

        return array_values(array_unique(array_map('strval', $found[1])));
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return list<array{id:string,level:string,count?:int,names?:list<string>}>
     */
    private static function robotsIssues(RobotsTruth $truth, array $settings): array
    {
        $issues = [];

        if (!$truth->isServed()) {
            return [['id' => 'absent', 'level' => 'warn']];
        }

        $blockedAll = [];
        foreach ($truth->verdicts() as $id => $verdict) {
            if ($verdict->blocked && $verdict->governedBy === '*' && $verdict->decidedBy !== CrawlerVerdict::SOURCE_MANAGED) {
                $blockedAll[] = $id;
            }
        }
        if ($blockedAll !== []) {
            $issues[] = ['id' => 'star_blocks_all', 'level' => 'danger', 'count' => \count($blockedAll)];
        }

        if (
            $truth->sitemaps() === []
            && (string) ($settings['enable_sitemap'] ?? '0') === '1'
        ) {
            $issues[] = ['id' => 'no_sitemap_line', 'level' => 'warn'];
        }

        $disagreeing = [];
        if ((string) ($settings['enable_robots'] ?? '0') === '1') {
            foreach ($truth->disagreements($settings) as [$verdict, $_wanted]) {
                $disagreeing[] = $verdict->userAgent;
            }
        }
        if ($disagreeing !== []) {
            $issues[] = [
                'id'    => 'disagrees',
                'level' => 'warn',
                'count' => \count($disagreeing),
                'names' => \array_slice($disagreeing, 0, 8),
            ];
        }

        return $issues;
    }
}
