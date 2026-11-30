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
use AiBoost\V1\Core\Preview\PreviewSite;
use AiBoost\V1\Core\Preview\Utf8Clip;
use AiBoost\V1\Core\Sitemap\SitemapFacts;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PreviewSitemap implements TaskHandler
{
    private const SITEMAP_MAX_BYTES = 512000;

    public function __construct(private readonly PreviewSite $site)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $origin = OwnOrigin::of($this->site->root);
        if ($origin === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $part = trim((string) $request->fields->raw('part', ''));
        $url  = self::sitemapAddress($origin, $part);
        if ($url === null) {
            return self::sitemapReply('', null, false, 'refused', '', $origin);
        }
        $res = SelfFetch::guarded($url, $origin->guard(), 20.0, 5);

        return self::sitemapReply(
            $res['url'],
            $res['http'],
            $res['status'] === 'ok' && (int) $res['http'] === 200,
            $res['reason'],
            (string) ($res['body'] ?? ''),
            $origin
        );
    }

    /** @phpstan-return array<string,mixed> */
    private static function sitemapReply(string $url, ?int $http, bool $reachable, string $reason, string $xml, OwnOrigin $origin): array
    {
        return [
            'ok'        => true,
            'url'       => $url,
            'http'      => $http,
            'reachable' => $reachable,
            'reason'    => $reason,
            'bytes'     => \strlen($xml),
            'truncated' => \strlen($xml) > self::SITEMAP_MAX_BYTES,
            'xml'       => Utf8Clip::to($xml, self::SITEMAP_MAX_BYTES),
            'stats'     => self::sitemapStats($xml, $origin),
        ];
    }

    private static function sitemapAddress(OwnOrigin $origin, string $part): ?string
    {
        return $part === '' ? $origin->url('sitemap.xml') : $origin->allow($part);
    }

    /**
     * @phpstan-return array<string,mixed>
     */
    private static function sitemapStats(string $xml, ?OwnOrigin $origin = null): array
    {
        if ($xml === '' || SitemapFacts::rootElement($xml) === '') {
            return ['isIndex' => false, 'parsed' => false, 'isSitemap' => false, 'urls' => 0,
                    'images' => 0, 'hreflang' => 0, 'languages' => [], 'latest' => '', 'paths' => [], 'parts' => []];
        }

        $isIndex   = SitemapFacts::isIndex($xml);
        $isSitemap = SitemapFacts::isSitemap($xml);

        $locs = SitemapFacts::locs($xml);

        preg_match_all('/<lastmod>\s*(.*?)\s*<\/lastmod>/i', $xml, $mods);
        preg_match_all('/hreflang="([^"]+)"/i', $xml, $langs);

        $paths = [];
        foreach ($isIndex ? [] : $locs as $loc) {
            $path    = (string) parse_url($loc, PHP_URL_PATH);
            $segment = explode('/', trim($path, '/'))[0];
            $key     = $segment === '' ? '/' : '/' . $segment;
            $paths[$key] = ($paths[$key] ?? 0) + 1;
        }
        arsort($paths);

        $languages = [];
        foreach ($langs[1] as $tag) {
            $languages[$tag] = ($languages[$tag] ?? 0) + 1;
        }

        $lastmods = array_values(array_filter($mods[1]));
        sort($lastmods);

        return [
            'isIndex'   => $isIndex,
            'parsed'    => true,
            'isSitemap' => $isSitemap,
            'urls'      => \count($locs),
            'images'    => \count(SitemapFacts::imageLocs($xml)),
            'hreflang'  => \count($langs[1]),
            'languages' => $languages,
            'latest'    => $lastmods === [] ? '' : (string) end($lastmods),
            'paths'     => \array_slice($paths, 0, 10, true),
            'parts'     => array_map(
                static fn (array $part): array => $part + ['opens' => $origin !== null && $origin->allow($part['url']) !== null],
                SitemapFacts::parts($xml)
            ),
        ];
    }
}
