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
use AiBoost\V1\Core\Preview\RunAddresses;
use AiBoost\V1\Core\Sitemap\SitemapFacts;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PreviewAddresses implements TaskHandler
{
    private const PAGE_TIMEOUT = 20.0;

    private const ADDRESS_CAP = 100;

    private const CHILD_CAP = 50;

    private const CHILD_SECONDS = 30.0;

    public function __construct(private readonly PreviewSite $site)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $origin = OwnOrigin::of($this->site->root);
        if ($origin === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $begun   = microtime(true);
        $elapsed = static fn (): float => microtime(true) - $begun;
        $sitemap = static function (string $url, float $timeout) use ($origin): ?string {
            $answer = SelfFetch::guarded($url, $origin->guard(), $timeout, 5);

            return $answer['status'] === 'ok'
                && (int) $answer['http'] === 200
                && self::isSitemapDocument((string) $answer['body'])
                ? (string) $answer['body'] : null;
        };

        $body  = $sitemap($origin->url('sitemap.xml'), self::PAGE_TIMEOUT);
        $read  = $body !== null;
        $found = $read ? self::locations(
            $body,
            $origin,
            static fn (string $child): ?string => $sitemap(
                $child,
                max(1.0, min(self::PAGE_TIMEOUT, self::CHILD_SECONDS - $elapsed()))
            ),
            $elapsed
        ) : [];

        $source = match (true) {
            $found !== [] => 'sitemap',
            $read         => 'sitemap-unusable',
            default       => 'menu',
        };

        if ($found === []) {
            foreach ($this->site->pages() as $url) {
                $url = trim($url);
                if ($url !== '') {
                    $found[] = $url;
                }
            }
            $found = array_values(array_unique($found));
        }

        $shape    = $this->site->shape;
        $prefixes = $shape->sefLanguagePrefixes();

        return [
            'ok'        => true,
            'source'    => $source,
            'found'     => \count($found),
            'capped'    => \count($found) > self::ADDRESS_CAP,
            'languages' => max(1, \count($prefixes)),
            'urls'      => RunAddresses::evenlyAcrossLanguages(
                $found,
                $prefixes,
                $shape->basePath(),
                self::ADDRESS_CAP,
                $shape->sefServedBare()
            ),
        ];
    }

    private static function isSitemapDocument(string $xml): bool
    {
        return SitemapFacts::isSitemap($xml);
    }

    /**
     * @phpstan-return list<string>
     */
    private static function locations(string $xml, OwnOrigin $origin, ?\Closure $read = null, ?\Closure $elapsed = null): array
    {
        $documents = [$xml];

        if (SitemapFacts::isIndex($xml)) {
            $documents = [];
            $started   = microtime(true);
            $elapsed ??= static fn (): float => microtime(true) - $started;
            $tried     = 0;

            foreach (SitemapFacts::locs($xml) as $child) {
                if ($read === null || $tried >= self::CHILD_CAP || $elapsed() >= self::CHILD_SECONDS) {
                    break;
                }
                $allowed = $origin->allow($child);
                if ($allowed === null) {
                    continue;
                }
                $tried++;
                $body = $read($allowed);
                if ($body !== null && !SitemapFacts::isIndex($body)) {
                    $documents[] = $body;
                }
            }
        }

        $urls = [];
        foreach ($documents as $document) {
            foreach (SitemapFacts::locs($document) as $url) {
                $allowed = $origin->allow($url);

                if ($allowed !== null) {
                    $urls[$allowed] = true;
                }
            }
        }

        return array_keys($urls);
    }
}
