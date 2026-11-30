<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Http\OwnOrigin;
use AiBoost\V1\Core\Http\SelfFetch;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\UrlCheck\UrlCheck;

defined('ABSPATH') or die;

final class UrlStatusCheck implements TaskHandler
{
    public const TIMEOUT = 8.0;

    public function __construct(private readonly string $siteRoot)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $origin = OwnOrigin::of($this->siteRoot);
        if ($origin === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $submitted = trim((string) $request->fields->raw('url', ''));
        $target    = $submitted === '' ? $origin->url('') : $submitted;
        $fetched   = SelfFetch::guarded($target, $origin->guard(), self::TIMEOUT, UrlCheck::MAX_HOPS);

        return ['ok' => true, 'result' => UrlCheck::assess($target, $fetched)->toArray()];
    }
}
