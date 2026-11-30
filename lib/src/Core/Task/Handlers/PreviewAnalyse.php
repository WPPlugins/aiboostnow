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
use AiBoost\V1\Core\Preview\AnalysisSite;
use AiBoost\V1\Core\Preview\PageAnalysis;
use AiBoost\V1\Core\Preview\PreviewSite;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PreviewAnalyse implements TaskHandler
{
    private const PAGE_TIMEOUT = 20.0;

    public function __construct(private readonly PreviewSite $site)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $origin = OwnOrigin::of($this->site->root);
        if ($origin === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $submitted = trim((string) $request->fields->raw('url', ''));
        $target    = $submitted === '' ? $origin->url('') : $submitted;

        $res = SelfFetch::guarded($target, $origin->guard(), self::PAGE_TIMEOUT, 5);

        if ($res['status'] !== 'ok') {
            $refused = $res['status'] === 'refused';

            return [
                'ok'      => true,
                'fetched' => false,
                'url'     => $refused ? '' : $res['url'],
                'http'    => $refused ? null : $res['http'],
                'reason'  => (string) $res['reason'],
            ] + $this->site->editorOf($refused ? '' : $res['url']);
        }

        return [
            'ok'      => true,
            'fetched' => true,
            'http'    => $res['http'],
            'reason'  => '',
        ] + PageAnalysis::assess(
            ['url' => (string) $res['url'], 'html' => (string) $res['body'], 'headers' => $res['headers']],
            AnalysisSite::read($origin, $this->site->files)
        ) + $this->site->editorOf((string) $res['url']);
    }
}
