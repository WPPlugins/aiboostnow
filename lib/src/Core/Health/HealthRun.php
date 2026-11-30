<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Hold\HoldStanding;
use AiBoost\V1\Core\Http\OwnOrigin;
use AiBoost\V1\Core\Http\PastTheCache;
use AiBoost\V1\Core\Http\PublicAddress;
use AiBoost\V1\Core\Http\SelfFetch;
use AiBoost\V1\Core\Page\HeadFacts;
use AiBoost\V1\Core\Output\Marker;
use AiBoost\V1\Core\Served\SiteReach;
use AiBoost\V1\Core\Sitemap\SitemapFacts;

defined('ABSPATH') or die;

final class HealthRun
{
    private const PATHS = [
        Artefacts::PAGE    => '/',
        Artefacts::ROBOTS  => '/robots.txt',
        Artefacts::SITEMAP => '/sitemap.xml',
        Artefacts::LLMS    => '/llms.txt',
    ];

    public const WHOLE_SITE_TIMEOUT = 30.0;

    public const BUDGET = 75.0;

    public const OUT_OF_TIME = 'out-of-time';

    public const LEFT_FOR_THE_SAMPLE = 'left-for-the-sample';

    /** @phpstan-param array<string,mixed> $settings */
    public static function look(
        string $siteRoot,
        float $timeout = 6.0,
        array $settings = [],
        string $article = '',
        ?float $wholeSiteTimeout = null,
        ?float $budget = null
    ): Artefacts {
        $origin = OwnOrigin::of($siteRoot);
        if ($origin === null) {
            return Artefacts::none();
        }

        $deadline = microtime(true) + ($budget ?? self::BUDGET);

        $guard = $origin->guard();
        $seen  = [];

        $wholeSiteTimeout ??= self::WHOLE_SITE_TIMEOUT;

        $cacheBuster = PastTheCache::token();

        foreach (self::PATHS as $name => $path) {
            $seen[$name] = $name === Artefacts::PAGE
                ? self::readPage($origin->url($path), $guard, $timeout, $deadline, $cacheBuster)
                : self::fetch(
                    $origin->url($path),
                    $guard,
                    \in_array($name, [Artefacts::SITEMAP, Artefacts::LLMS], true) ? $wholeSiteTimeout : $timeout,
                    $deadline
                );
        }

        $page = $seen[Artefacts::PAGE];
        if ($page->isSeen() && HealthRows::isOn($settings, 'enable_opengraph')) {
            $image = self::ogImage($page->body());
            if ($image !== '') {
                $seen[Artefacts::SHARE_IMAGE] = self::fetch(
                    self::absolute($image, $origin),
                    static fn (string $url): ?string => $guard($url) ?? PublicAddress::allow($url),
                    $timeout,
                    $deadline,
                    'HEAD'
                );
            }
        }

        if ($article !== '' && HealthTrees::switchedOn($settings, HealthTree::READS_AN_ARTICLE)) {
            $seen[Artefacts::ARTICLE] = self::readPage($article, $guard, $timeout, $deadline, $cacheBuster);
        }

        if (HealthTrees::switchedOn($settings, HealthTree::READS_THE_NEWS_FILE)) {
            $seen[Artefacts::NEWS_FILE] = self::fetch(
                $origin->url('/' . HealthTrees::address(HealthTree::READS_THE_NEWS_FILE)),
                $guard,
                $wholeSiteTimeout,
                $deadline
            );
        }

        $sitemap = $seen[Artefacts::SITEMAP];
        if ($sitemap->isSeen()) {
            if (SitemapFacts::isIndex($sitemap->body()) && Marker::signsSitemap($sitemap->body())) {
                $children = HealthRows::parts($sitemap->body());
                $read     = self::childrenRead(\count($children));
                foreach ($children as $i => $url) {
                    $seen[Artefacts::SITEMAP_CHILD_PREFIX . $i] = isset($read[$i])
                        ? self::fetch($url, $guard, $wholeSiteTimeout, $deadline)
                        : Artefact::couldNotLook($url, self::LEFT_FOR_THE_SAMPLE);
                }
            }
            foreach (self::sample(HealthRows::pages(Artefacts::of($seen))) as $i => $url) {
                $seen[Artefacts::SAMPLE_PREFIX . $i] = self::fetch($url, $guard, $timeout, $deadline, 'HEAD');
            }
        }

        return Artefacts::of($seen);
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<TrackingIdsPort> $trackingIds
     * @phpstan-param list<string> $heldByFiles
     * @phpstan-param array<string,string> $namedWriters
     * @phpstan-return list<HealthRow>
     */
    public static function run(
        string $siteRoot,
        array $settings,
        float $timeout = 6.0,
        ?SiteLanguage $language = null,
        string $article = '',
        bool $robotsWritable = true,
        ?ExtensionHealthRows $extensions = null,
        ?HoldStanding $standing = null,
        ?float $wholeSiteTimeout = null,
        ?float $budget = null,
        ?SiteReach $reach = null,
        bool $forcesHttps = true,
        array $trackingIds = [],
        array $heldByFiles = [],
        array $namedWriters = []
    ): array {
        $deadline = microtime(true) + ($budget ?? self::BUDGET);

        $seen = self::look($siteRoot, $timeout, $settings, $article, $wholeSiteTimeout, $budget);

        return HealthRows::build(
            $seen,
            $settings,
            $language,
            $robotsWritable,
            $standing,
            $extensions,
            $reach,
            OneSiteAddress::row($siteRoot, $forcesHttps, $timeout, $deadline, HeadFacts::title($seen->get(Artefacts::PAGE)->body())),
            $trackingIds,
            $heldByFiles,
            $namedWriters
        );
    }

    /**
     * @param array{status:string,http:?int,body:?string,reason:string,url:string} $res
     */
    public static function asArtefact(array $res): Artefact
    {
        $http = $res['http'];

        if ($http !== null && $http >= 200 && $http < 300 && \is_string($res['body'] ?? null)) {
            return Artefact::fetched($res['url'], $http, (string) $res['body']);
        }
        if ($http === 404 || $http === 410) {
            return Artefact::absent($res['url'], $http);
        }

        return Artefact::couldNotLook($res['url'], $res['reason'], $http);
    }

    private static function readPage(string $url, \Closure $guard, float $timeout, float $deadline, string $cacheBuster): Artefact
    {
        return self::fetch($url, $guard, $timeout, $deadline, 'GET', $cacheBuster);
    }

    private static function fetch(
        string $url,
        \Closure $guard,
        float $timeout,
        float $deadline,
        string $method = 'GET',
        string $cacheBuster = ''
    ): Artefact {
        $limit = min($timeout, floor($deadline - microtime(true)));
        if ($limit < 1.0) {
            return Artefact::couldNotLook($url, self::OUT_OF_TIME);
        }

        $res = SelfFetch::guarded($cacheBuster === '' ? $url : PastTheCache::address($url, $cacheBuster), $guard, $limit, 5, $method);
        if ($cacheBuster !== '') {
            $res['url'] = PastTheCache::plain($res['url'], $cacheBuster);
        }
        $http = $res['http'];

        if (\in_array($res['reason'], [SelfFetch::TIMED_OUT, SelfFetch::TRANSPORT_ERROR], true)) {
            return Artefact::couldNotLook($res['url'], $res['reason'], $http);
        }

        if ($http !== null && $http >= 200 && $http < 300) {
            return Artefact::fetched($res['url'], $http, (string) ($res['body'] ?? ''))->withHeaders(...$res['headers']);
        }
        if ($http === 404 || $http === 410) {
            return Artefact::absent($res['url'], $http);
        }

        return Artefact::couldNotLook($res['url'], $res['reason'], $http);
    }

    /** @phpstan-return array<int,true> the positions of the index files the run reads: every one up to three, else the first, the middle and the last, since each of AI Boost's files rebuilds the whole list */
    private static function childrenRead(int $count): array
    {
        $positions = $count <= 3 ? range(0, $count - 1) : [0, intdiv($count - 1, 2), $count - 1];

        return $count === 0 ? [] : array_fill_keys($positions, true);
    }

    /**
     * @param list<string> $urls
     * @return list<string>
     */
    public static function sample(array $urls): array
    {
        $total = \count($urls);
        if ($total === 0) {
            return [];
        }
        if ($total <= HealthRows::SAMPLE_SIZE) {
            return $urls;
        }

        $out  = [];
        $step = $total / HealthRows::SAMPLE_SIZE;
        for ($i = 0; $i < HealthRows::SAMPLE_SIZE; $i++) {
            $out[] = $urls[(int) floor($i * $step)];
        }

        return array_values(array_unique($out));
    }

    private static function absolute(string $url, OwnOrigin $origin): string
    {
        if (preg_match('~^[a-z][a-z0-9+.\-]*://~i', $url) === 1) {
            return $url;
        }

        return $origin->url($url);
    }

    private static function ogImage(string $html): string
    {
        if (preg_match_all('#<meta\b[^>]*>#i', HeadFacts::liveMarkup($html), $tags) >= 1) {
            foreach ($tags[0] as $tag) {
                $property = HeadFacts::attr($tag, 'property') ?? HeadFacts::attr($tag, 'name');
                if ($property === null || strtolower(trim($property)) !== 'og:image') {
                    continue;
                }
                $content = HeadFacts::attr($tag, 'content');
                if ($content !== null && $content !== '') {
                    return $content;
                }
            }
        }

        return '';
    }
}
