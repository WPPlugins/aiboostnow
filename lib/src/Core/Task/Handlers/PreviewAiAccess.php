<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Health\HealthRows;
use AiBoost\V1\Core\Http\OwnOrigin;
use AiBoost\V1\Core\Http\PastTheCache;
use AiBoost\V1\Core\Http\SelfFetch;
use AiBoost\V1\Core\Preview\AiAccess;
use AiBoost\V1\Core\Preview\PreviewSite;
use AiBoost\V1\Core\Served\RobotsTruth;
use AiBoost\V1\Core\Served\RobotsTxt;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PreviewAiAccess implements TaskHandler
{
    private const PAGE_TIMEOUT = 20.0;

    private const ROBOTS_TIMEOUT = 10.0;

    public function __construct(private readonly PreviewSite $site)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $origin = OwnOrigin::of($this->site->root);
        if ($origin === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $body  = self::servedRobots($origin) ?? $this->site->files->read('robots.txt');
        $truth = $body === null ? RobotsTruth::notServed() : RobotsTruth::fromFile($body);

        $home = SelfFetch::guarded($origin->url(''), $origin->guard(), self::PAGE_TIMEOUT, 5);

        $settings = $this->site->settings();

        return ['ok' => true, 'url' => $origin->url('')]
            + AiAccess::assess($truth, $home, $this->site->reach(), HealthRows::isOn($settings, 'enable_robots'));
    }

    private static function servedRobots(OwnOrigin $origin): ?string
    {
        $address = PastTheCache::address($origin->url(RobotsTxt::NAME), PastTheCache::token());
        $res     = SelfFetch::guarded($address, $origin->guard(), self::ROBOTS_TIMEOUT, 5);
        $body    = (string) $res['body'];

        return $res['status'] === 'ok' && !str_starts_with(ltrim($body, " \t\r\n\xEF\xBB\xBF"), '<') ? $body : null;
    }
}
