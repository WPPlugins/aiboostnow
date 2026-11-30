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
use AiBoost\V1\Core\Preview\JsonLdExtractor;
use AiBoost\V1\Core\Preview\OurOutput;
use AiBoost\V1\Core\Preview\PreviewSite;
use AiBoost\V1\Core\Preview\RenderedHead;
use AiBoost\V1\Core\Preview\RichResultEligibility;
use AiBoost\V1\Core\Preview\Utf8Clip;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PreviewPage implements TaskHandler
{
    private const MAX_BLOCK = 80000;
    private const MAX_NODE  = 24000;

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

        $html = (string) $res['body'];
        $head = new RenderedHead($html);

        return [
            'ok'       => true,
            'fetched'  => true,
            'url'      => $res['url'],
            'http'     => $res['http'],
            'reason'   => '',
            'hasBlock' => $head->hasAiBoostBlock(),
            'serp'     => [
                'title'       => $head->title(),
                'description' => $head->metaDescription(),
                'canonical'   => $head->canonical(),
                'robots'      => $head->robots(),
                'noindex'     => $head->isNoindex(),
            ],
            'social'   => $head->socialTags(),
            'code'     => [
                'block'  => Utf8Clip::to(OurOutput::blocks($html), self::MAX_BLOCK),
                'native' => self::nativeTags($head, $html),
            ],
            'schema'   => self::schema($html),
        ] + $this->site->editorOf($res['url']);
    }

    /**
     * @phpstan-return list<array{name:string,value:string,ours:bool|null}>
     */
    private static function nativeTags(RenderedHead $head, string $html): array
    {
        $values = [
            'title'       => $head->title(),
            'description' => $head->metaDescription(),
            'canonical'   => $head->canonical(),
            'robots'      => $head->robots(),
        ];

        $canTell = $head->hasNamedBlock();

        $out = [];
        foreach (array_keys($values) as $signal) {
            $out[] = [
                'name'  => $signal,
                'value' => $values[$signal],
                'ours'  => $canTell ? OurOutput::weEmit($signal, $html) : null,
            ];
        }

        return $out;
    }

    /**
     * @phpstan-return array{count:int,malformed:int,nodes:list<array<string,mixed>>}
     */
    private static function schema(string $html): array
    {
        $nodes = JsonLdExtractor::nodes($html);
        $out   = [];
        foreach ($nodes as $node) {
            $out[] = [
                'types'       => JsonLdExtractor::types($node),
                'pretty'      => Utf8Clip::to(JsonLdExtractor::pretty($node), self::MAX_NODE),
                'eligibility' => RichResultEligibility::assess($node),
            ];
        }

        return [
            'count'     => \count($nodes),
            'malformed' => JsonLdExtractor::malformedCount($html),
            'nodes'     => $out,
        ];
    }
}
