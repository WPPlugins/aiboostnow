<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

use AiBoost\V1\Core\Host\HostFacts;

defined('ABSPATH') or die;

final class PageResolver implements PageResolverPort
{
    private ?PageContext $resolved = null;

    public function __construct(
        private readonly RequestPort $request,
        private readonly IndexabilityPolicy $indexability
    ) {
    }

    public function resolve(): PageContext
    {
        return $this->resolved ??= $this->build();
    }

    private function build(): PageContext
    {
        $rawId = $this->request->currentId();
        $home  = $this->request->isHomepage();
        $facts = $this->request->pageFacts();

        [$type, $entityKind, $entityId] = $this->answersWithError()
            ? [PageType::UNKNOWN, '', 0]
            : [$facts->type, $facts->entityKind, $facts->entityId];

        $canonical = $this->bareCurrentUrl();

        [$indexable, $noindexReason] = $this->indexability->forRenderedPage(
            $type,
            $this->siteShapedIndexability()->pathIsExcluded((string) parse_url($canonical, PHP_URL_PATH)),
            $facts->archive
        );

        if (!$indexable && !$this->answersWithError() && $this->ownAnswerIndexes($entityKind, $entityId)) {
            [$indexable, $noindexReason] = [true, ''];
        }

        if ($facts->behindPassword && !$this->answersWithError()) {
            [$indexable, $noindexReason] = [false, 'behind a password'];
        }

        return new PageContext(
            type:                $type,
            entityKind:          $entityKind,
            entityId:            $entityId,
            rawId:               $rawId,
            isHomepage:          $home,
            language:            $this->request->activeLanguage(),
            siteDefaultLanguage: $this->request->siteDefaultLanguage(),
            canonical:           $canonical,
            indexable:           $indexable,
            noindexReason:       $noindexReason,
            listsItems:          $facts->listsOtherItems,
            listsCategories:     $facts->listsCategories,
        );
    }

    private function ownAnswerIndexes(string $entityKind, int $entityId): bool
    {
        return $this->request instanceof OwnRobotsPort
            && RobotsChoice::indexes(RobotsChoice::fromStored($this->request->ownRobots($entityKind, $entityId)));
    }

    private function answersWithError(): bool
    {
        return $this->request instanceof ResponseStatusPort && $this->request->answersWithError();
    }

    private function siteShapedIndexability(): IndexabilityPolicy
    {
        if (!$this->request instanceof SiteShapePort) {
            return $this->indexability;
        }

        return $this->indexability->withSiteShape(
            $this->request->basePath(),
            $this->request->sefLanguagePrefixes(),
            $this->request->sefServedBare()
        );
    }

    private function bareCurrentUrl(): string
    {
        $url   = $this->request->currentUrl();
        $parts = $url === '' ? false : parse_url($url);

        if ($parts === false) {
            return $url;
        }

        $scheme = (string) ($parts['scheme'] ?? '');
        $host   = (string) ($parts['host'] ?? '');
        $path   = (string) ($parts['path'] ?? '');
        $query  = self::identifyingQuery((string) ($parts['query'] ?? ''));

        if ($query !== '' && $this->request instanceof SefAddressPort && $this->request->routesThisPageIntoItsPath()) {
            [$path, $query] = $this->sefPathAndQuery($this->request, $path, $query);
        }

        if ($host === '' && $scheme !== '') {
            return $url;
        }

        $prefix = '';

        if ($host !== '') {
            $configured = self::configuredOrigin($this->request->configuredSiteUrl());
            $prefix     = $configured !== ''
                ? $configured
                : ($scheme === '' ? '//' : $scheme . '://') . $host;
            $path       = $path === '' ? '/' : $path;
        }

        return $prefix . $path . ($query === '' ? '' : '?' . $query);
    }

    /** @phpstan-return array{0:string,1:string} */
    private function sefPathAndQuery(SefAddressPort $router, string $path, string $query): array
    {
        $routerLeft = '';

        if (self::carriesRoutingVariables($query)) {
            $routed = parse_url($router->routedAddressOfThisPage());
            $routedPath = \is_array($routed) ? (string) ($routed['path'] ?? '') : '';

            if ($routedPath === '') {
                return [$path, $query];
            }

            $path       = $routedPath;
            $routerLeft = (string) ($routed['query'] ?? '');
        }

        return [$path, self::identifyingQuery(implode('&', [$routerLeft, ...self::selectingPairs($query)]))];
    }

    /** @phpstan-return list<string> */
    private static function selectingPairs(string $query): array
    {
        $words    = HostFacts::addressWords();
        $pairs    = explode('&', $query);
        $selects  = $words->contentSelectingVariables;
        $searched = array_filter(
            $pairs,
            static fn (string $pair): bool => $words->searchQueryVariable !== ''
                && self::nameOf($pair) === $words->searchQueryVariable && self::valueOf($pair) !== ''
        );

        if ($searched !== []) {
            $selects = [...$selects, ...$words->searchFilterVariables];
        }

        return array_values(array_filter(
            $pairs,
            static fn (string $pair): bool => isset($words->pagingVariablesToTheirFirstPage[self::nameOf($pair)])
                || (\in_array(self::nameOf($pair), $selects, true) && self::valueOf($pair) !== '')
        ));
    }

    private static function valueOf(string $pair): string
    {
        return explode('=', $pair, 2)[1] ?? '';
    }

    private static function carriesRoutingVariables(string $query): bool
    {
        $routing = HostFacts::addressWords()->routingVariables;
        foreach (explode('&', $query) as $pair) {
            if (\in_array(self::nameOf($pair), $routing, true)) {
                return true;
            }
        }

        return false;
    }

    private static function nameOf(string $pair): string
    {
        $name = strtolower(urldecode(explode('=', $pair, 2)[0]));
        $open = strpos($name, '[');

        return $open === false ? $name : substr($name, 0, $open);
    }

    private static function configuredOrigin(string $configured): string
    {
        $configured = trim($configured);

        if ($configured === '') {
            return '';
        }

        $parts = parse_url($configured);
        $host  = \is_array($parts) ? (string) ($parts['host'] ?? '') : '';

        if ($host === '') {
            return '';
        }

        $scheme = (string) ($parts['scheme'] ?? '');
        $port   = isset($parts['port']) ? ':' . (int) $parts['port'] : '';

        return ($scheme === '' ? '//' : $scheme . '://') . $host . $port;
    }

    /**
     * @var list<string>
     */
    private const TRACKING_PARAMS = [
        'fbclid', 'gclid', 'msclkid', 'mc_cid', 'mc_eid',
        'gbraid', 'wbraid', 'srsltid', '_ga', 'nc',
    ];

    private const TRACKING_PREFIX_PATTERN = '/^(?:utm|hsa)_/';

    public static function identifyingQuery(string $query): string
    {
        if ($query === '') {
            return '';
        }

        $kept  = [];
        $words = HostFacts::addressWords();

        foreach (explode('&', $query) as $pair) {
            if ($pair === '') {
                continue;
            }

            [$rawName, $rawValue] = array_pad(explode('=', $pair, 2), 2, '');

            $name = strtolower(urldecode($rawName));

            if (preg_match(self::TRACKING_PREFIX_PATTERN, $name) === 1) {
                continue;
            }

            if (in_array($name, self::TRACKING_PARAMS, true) || in_array($name, $words->viewOnlyVariables, true)) {
                continue;
            }

            if (
                isset($words->pagingVariablesToTheirFirstPage[$name])
                && self::namesTheFirstPage($words->pagingVariablesToTheirFirstPage[$name], urldecode($rawValue))
            ) {
                continue;
            }

            $kept[$name][] = $pair;
        }

        ksort($kept);

        return implode('&', array_merge(...array_values($kept)));
    }

    public static function selectsContent(string $query): bool
    {
        if (self::carriesRoutingVariables($query)) {
            return true;
        }

        return self::identifyingQuery(implode('&', self::selectingPairs($query))) !== '';
    }

    private const FIRST_INTEGER = '/[-+]?[0-9]+/';

    private static function namesTheFirstPage(int $firstPage, string $value): bool
    {
        $selected = preg_match(self::FIRST_INTEGER, $value, $digits) === 1 ? (int) $digits[0] : 0;

        return $selected <= $firstPage;
    }
}
