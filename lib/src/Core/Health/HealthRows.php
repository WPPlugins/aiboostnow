<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Ai\ContentSignals;
use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Hold\HoldStanding;
use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Output\Marker;
use AiBoost\V1\Core\Page\HeadFacts;
use AiBoost\V1\Core\Served\FileSetAside;
use AiBoost\V1\Core\Served\ManagedBlock;
use AiBoost\V1\Core\Served\RobotsTruth;
use AiBoost\V1\Core\Served\SiteReach;
use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Settings\OutputGroups;
use AiBoost\V1\Core\Sitemap\SitemapFacts;

defined('ABSPATH') or die;

final class HealthRows
{
    /**
     * @return list<string> every row id, in the order the screen draws them
     */
    public static function ids(): array
    {
        return ['master_output', 'site_language', ...OutputGroups::ids(), VerificationRow::ID, OneSiteAddress::ID, 'noindex_global', 'emptied_elsewhere', ...Hold::healthRowIds()];
    }

    public const SAMPLE_SIZE = 5;

    public const ROBOTS_NOT_WRITABLE = 'COM_AIBOOST_HEALTH_ROBOTS_NOT_WRITABLE';

    public const HOME_PAGE_ANSWERED_404 = 'COM_AIBOOST_HEALTH_HOME_PAGE_ANSWERED_404';

    public const ARTICLE_ANSWERED_404 = 'COM_AIBOOST_HEALTH_ARTICLE_ANSWERED_404';

    public const SITEMAP_MISSING = 'COM_AIBOOST_HEALTH_SITEMAP_MISSING';

    public const FILE_HELD = 'COM_AIBOOST_FILE_HELD';

    public const PLAN_UPDATES_HREF = '#/plan-and-updates';

    private const CHECKS = [
        'titles'    => ['canonical', 'headTagsShared'],
        'schema'    => ['jsonLdType', 'jsonLdShared'],
        'social'    => ['socialTags', 'twitterCards', 'shareImage'],
        'sitemap'   => ['sitemapServed', 'sitemapSef', 'sitemapUrls'],
        'aeo'       => ['llmsTxt'],
        'crawlers'  => ['robotsTxt', 'contentSignals'],
    ];

    /**
     * @phpstan-param array<string,mixed> $settings the owner's blob — the QUESTION half
     * @phpstan-param list<TrackingIdsPort> $trackingIds
     * @phpstan-param list<string> $heldByFiles the addresses a file in the site's root holds
     * @phpstan-param array<string,string> $namedWriters artefact => the name key of a writer the host lists for it, said where the bytes name nobody
     * @phpstan-return list<HealthRow>
     */
    public static function build(
        Artefacts $seen,
        array $settings,
        ?SiteLanguage $language = null,
        bool $robotsWritable = true,
        ?HoldStanding $standing = null,
        ?ExtensionHealthRows $extensions = null,
        ?SiteReach $reach = null,
        ?HealthRow $oneAddress = null,
        array $trackingIds = [],
        array $heldByFiles = [],
        array $namedWriters = []
    ): array {
        $reach ??= SiteReach::root();
        $page    = $seen->get(Artefacts::PAGE);
        $writers = self::writersOf($page, $settings);

        $rows = [self::masterOutput($settings, $page), self::siteLanguage($language ?? SiteLanguage::unreadable(), $settings)];
        foreach (OutputGroups::ids() as $group) {
            $rows[] = self::group($group, $seen, $settings, $writers, $robotsWritable, $reach, $trackingIds, $heldByFiles, $namedWriters);
            if ($group === 'crawlers') {
                array_push($rows, ...CloudflarePartRow::rows($seen->get(Artefacts::ROBOTS), $settings, $reach));
            }
        }
        $rows[] = VerificationRow::read($page, $settings);
        $rows[] = self::noindexGlobal($page);
        $rows[] = self::emptiedElsewhere($seen, $settings);

        $rows = EitherOr::apply(
            $rows,
            Conflicts::byArtefact($seen, $settings),
            $writers,
            Conflicts::signedByArtefact($seen),
            $seen->get(Artefacts::ARTICLE)->isSeen() ? self::writersOf($seen->get(Artefacts::ARTICLE), $settings) : null,
            [Artefacts::ROBOTS => WriterMarks::ofFile($seen->get(Artefacts::ROBOTS))],
            $namedWriters
        );

        $rows   = self::beforeNoindexGlobal($rows, [...$extensions?->rows($page, $settings) ?? [], $oneAddress ?? OneSiteAddress::unread()]);
        array_push($rows, ...Hold::healthRows($standing));

        return array_map(static fn (HealthRow $row): HealthRow => self::withPreviewLinks($row, $page, $settings), $rows);
    }

    /**
     * @phpstan-param list<HealthRow> $rows
     * @phpstan-param list<HealthRow> $suggestions
     * @phpstan-return list<HealthRow>
     */
    private static function beforeNoindexGlobal(array $rows, array $suggestions): array
    {
        $at = 0;
        foreach ($rows as $i => $row) {
            if ($row->id === 'noindex_global') {
                $at = $i;
                break;
            }
        }
        array_splice($rows, $at, 0, $suggestions);

        return $rows;
    }

    /** @phpstan-param array<string,mixed> $settings */
    public static function writersOf(Artefact $page, array $settings): PageWriters
    {
        if (!$page->isSeen()) {
            return PageWriters::none();
        }

        $body = $page->body();

        return PageWriters::read(
            $body,
            self::withoutOurBlock($body),
            self::ourBlock($body) !== '' || !HealthTrees::switchedOn($settings, HealthTree::WRITES_OWNER_CODE)
        );
    }

    /** @phpstan-param array<string,mixed> $settings */
    private static function withPreviewLinks(HealthRow $row, Artefact $page, array $settings): HealthRow
    {
        if ($row->id !== 'social' || !self::isOn($settings, 'enable_opengraph') || !$page->isSeen() || $page->url === '') {
            return $row;
        }

        $address = rawurlencode($page->url);

        return $row->withLinks([
            ['labelKey' => 'COM_AIBOOST_HEALTH_LINK_META_DEBUGGER', 'href' => 'https://developers.facebook.com/tools/debug/?q=' . $address],
            ['labelKey' => 'COM_AIBOOST_HEALTH_LINK_LINKEDIN_INSPECTOR', 'href' => 'https://www.linkedin.com/post-inspector/inspect/' . $address],
        ]);
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<TrackingIdsPort> $trackingIds
     * @phpstan-param list<string> $heldByFiles
     * @phpstan-param array<string,string> $namedWriters
     */
    private static function group(
        string $group,
        Artefacts $seen,
        array $settings,
        PageWriters $writers,
        bool $robotsWritable,
        SiteReach $reach,
        array $trackingIds,
        array $heldByFiles = [],
        array $namedWriters = []
    ): HealthRow {
        $checks = [];
        foreach (self::checksFor($group) as $check) {
            $checks[] = match ($check) {
                'canonical'      => self::canonical($group, $seen->get(Artefacts::PAGE), $settings),
                'jsonLdType'     => self::jsonLdType($group, $seen->get(Artefacts::PAGE), $settings),
                'headTagsShared' => SharedHeadTags::row($group, self::titleOf($group), $seen, $settings, $namedWriters[Artefacts::PAGE_SEO] ?? ''),
                'jsonLdShared'   => SharedJsonLdTypes::row($group, self::titleOf($group), $seen, $settings, $namedWriters[Artefacts::PAGE] ?? ''),
                'socialTags'     => self::socialTags($group, $seen->get(Artefacts::PAGE), $settings, $writers),
                'twitterCards'   => self::twitterCards($group, $seen->get(Artefacts::PAGE), $settings, $writers),
                'shareImage'     => self::shareImage($group, $seen->get(Artefacts::PAGE), $seen->get(Artefacts::SHARE_IMAGE), $settings),
                'sitemapServed'  => self::sitemapServed($group, $seen, $settings, $heldByFiles, $namedWriters, $reach),
                'sitemapSef'     => self::sitemapSef($group, $seen, $settings, $reach),
                'sitemapUrls'    => self::sitemapUrls($group, $seen, $settings),
                'llmsTxt'        => self::llmsTxt($group, $seen->get(Artefacts::LLMS), $settings, $reach, $heldByFiles, $namedWriters),
                'robotsTxt'      => self::robotsTxt($group, $seen->get(Artefacts::ROBOTS), $settings, $robotsWritable, $reach),
                'contentSignals' => self::contentSignals($group, $seen->get(Artefacts::ROBOTS), $settings),
                default => throw new \LogicException(
                    'Output group "' . $group . '" names a health check "' . $check . '" that has no reader.'
                ),
            };
        }
        foreach (HealthTrees::checks($group) as $check) {
            $checks[] = $check->row($group, self::titleOf($group), $seen, $settings, $trackingIds);
        }
        $checks = array_values(array_filter($checks));

        foreach ([Verdict::FAIL, Verdict::WARN, Verdict::COULD_NOT_CONFIRM] as $verdict) {
            foreach ($checks as $row) {
                if ($row->verdict === $verdict) {
                    return $row;
                }
            }
        }

        $passing = array_values(array_filter($checks, static fn (HealthRow $r): bool => $r->verdict === Verdict::PASS));
        if ($passing === []) {
            return $checks[0] ?? self::off(
                $group,
                self::titleOf($group),
                $seen->get(Artefacts::PAGE),
                $settings,
                OutputGroups::primary($group)
            );
        }

        $speaks = $passing[0];

        return new HealthRow(
            $group,
            Verdict::PASS,
            self::titleOf($group),
            $speaks->messageKey,
            $speaks->params,
            $speaks->evidence,
            $speaks->url
        );
    }

    /**
     * @return list<string>
     */
    private static function checksFor(string $group): array
    {
        if (!isset(self::CHECKS[$group]) && HealthTrees::checks($group) === []) {
            throw new \LogicException('No health checks declared for output group "' . $group . '".');
        }

        return self::CHECKS[$group] ?? [];
    }

    private static function titleOf(string $group): string
    {
        return (string) (OutputGroups::all()[$group]['titleKey'] ?? '');
    }

    /**
     * @param list<HealthRow> $rows
     */
    public static function badge(array $rows): int
    {
        return \count(array_filter($rows, static fn (HealthRow $r): bool => $r->verdict->isActionable()));
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function jsonLdType(string $group, Artefact $page, array $settings): HealthRow
    {
        $title = self::titleOf($group);

        if (!self::isOn($settings, 'enable_schema')) {
            return self::off($group, $title, $page, $settings, 'enable_schema');
        }
        if (!$page->wasLookedAt()) {
            return self::unseen($group, $title, $page);
        }
        if ($page->answered404()) {
            return self::saysAnswered404($group, $title, $page, self::HOME_PAGE_ANSWERED_404);
        }

        $ours   = self::ourBlock($page->body());
        $blocks = self::jsonLdBlocks($ours);

        $types  = [];
        $broken = '';
        foreach ($blocks as $block) {
            $decoded = json_decode($block, true);
            if (!is_array($decoded)) {
                if ($broken === '') {
                    $broken = PageWriters::snippet($block);
                }
                continue;
            }
            $types = array_merge($types, self::typesIn($decoded));
        }

        $strangerBroken = '';
        foreach (self::jsonLdBlocks(self::withoutOurBlock($page->body())) as $block) {
            if (!is_array(json_decode($block, true))) {
                $strangerBroken = PageWriters::snippet($block);
                break;
            }
        }

        if ($broken !== '') {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_JSONLD_BROKEN',
                [],
                $broken,
                $page->url
            );
        }

        if ($types === []) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_JSONLD_NONE_OURS',
                [],
                '',
                $page->url
            );
        }

        $wanted = trim((string) ($settings['schema_type'] ?? ''));
        if ($wanted !== '' && !\in_array($wanted, $types, true)) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                trim((string) ($settings['org_name'] ?? '')) === ''
                    ? 'COM_AIBOOST_HEALTH_JSONLD_TYPE_NEEDS_NAME'
                    : 'COM_AIBOOST_HEALTH_JSONLD_TYPE_MISSING',
                ['type' => $wanted],
                implode(', ', \array_slice(array_unique($types), 0, 8)),
                $page->url
            );
        }

        if ($strangerBroken !== '') {
            return new HealthRow(
                $group,
                Verdict::WARN,
                $title,
                'COM_AIBOOST_HEALTH_JSONLD_BROKEN_OTHER',
                [],
                $strangerBroken,
                $page->url
            );
        }

        return new HealthRow(
            $group,
            Verdict::PASS,
            $title,
            'COM_AIBOOST_HEALTH_JSONLD_OK',
            ['count' => (string) \count($blocks)],
            implode(', ', \array_slice(array_unique($types), 0, 8)),
            $page->url
        );
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function canonical(string $group, Artefact $page, array $settings): HealthRow
    {
        $title = self::titleOf($group);

        if (!self::isOn($settings, 'enable_canonical')) {
            return self::off($group, $title, $page, $settings, 'enable_canonical');
        }
        if (!$page->wasLookedAt()) {
            return self::unseen($group, $title, $page);
        }
        if ($page->answered404()) {
            return self::saysAnswered404($group, $title, $page, self::HOME_PAGE_ANSWERED_404);
        }

        $found = self::canonicalHrefs($page->body());

        if ($found === []) {
            return new HealthRow($group, Verdict::FAIL, $title, 'COM_AIBOOST_HEALTH_CANONICAL_NONE', [], '', $page->url);
        }
        if (\count($found) > 1) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_CANONICAL_MANY',
                ['count' => (string) \count($found)],
                implode(' | ', \array_slice($found, 0, 3)),
                $page->url
            );
        }

        if (self::sameAddress($found[0], $page->url)) {
            return new HealthRow($group, Verdict::PASS, $title, 'COM_AIBOOST_HEALTH_CANONICAL_OK', [], $found[0], $page->url);
        }

        return new HealthRow(
            $group,
            Verdict::WARN,
            $title,
            'COM_AIBOOST_HEALTH_CANONICAL_ELSEWHERE',
            [],
            $found[0],
            $page->url
        );
    }

    private static function noindexGlobal(Artefact $page): HealthRow
    {
        $title = 'COM_AIBOOST_HEALTH_NOINDEX';

        if (!$page->wasLookedAt()) {
            return self::unseen('noindex_global', $title, $page);
        }
        if ($page->answered404()) {
            return self::saysAnswered404('noindex_global', $title, $page, self::HOME_PAGE_ANSWERED_404);
        }

        foreach (HeadFacts::xRobotsTag($page->headers) as $content) {
            if (self::hidesPage($content)) {
                return new HealthRow(
                    'noindex_global',
                    Verdict::FAIL,
                    $title,
                    'COM_AIBOOST_HEALTH_NOINDEX_HEADER',
                    [],
                    'X-Robots-Tag: ' . $content,
                    $page->url
                );
            }
        }

        foreach (self::metaRobots($page->body()) as $content) {
            if (self::hidesPage($content)) {
                return new HealthRow(
                    'noindex_global',
                    Verdict::WARN,
                    $title,
                    'COM_AIBOOST_HEALTH_NOINDEX_ON',
                    [],
                    $content,
                    $page->url
                );
            }
        }

        return new HealthRow('noindex_global', Verdict::PASS, $title, 'COM_AIBOOST_HEALTH_NOINDEX_OFF', [], '', $page->url);
    }

    /** @phpstan-param array<string,mixed> $settings */
    private static function siteLanguage(SiteLanguage $language, array $settings): HealthRow
    {
        $id    = 'site_language';
        $title = 'COM_AIBOOST_HEALTH_LANGUAGE';

        if (!$language->isKnown()) {
            return new HealthRow($id, Verdict::COULD_NOT_CONFIRM, $title, 'COM_AIBOOST_HEALTH_LANGUAGE_UNKNOWN');
        }

        $single  = $language->countIsKnown() && $language->isSingleLanguage();
        $outputs = 'COM_AIBOOST_HEALTH_LANGUAGE_OUTPUTS_OFF';
        foreach (BuiltTrees::answering(LanguageOutputsTree::class) as $tree) {
            $said = $tree->languageOutputs($settings, $single);
            if ($said !== '') {
                $outputs = $said;
                break;
            }
        }

        return new HealthRow(
            $id,
            Verdict::PASS,
            $title,
            match (true) {
                !$language->countIsKnown() => 'COM_AIBOOST_HEALTH_LANGUAGE_DEFAULT',
                $single => 'COM_AIBOOST_HEALTH_LANGUAGE_ONE',
                default => 'COM_AIBOOST_HEALTH_LANGUAGE_MANY',
            },
            ['tag' => $language->tag, 'outputs' => $outputs]
        );
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function emptiedElsewhere(Artefacts $seen, array $settings): HealthRow
    {
        $id    = 'emptied_elsewhere';
        $title = 'COM_AIBOOST_HEALTH_EMPTIED_TITLE';

        foreach (HealthTrees::checks($id) as $check) {
            $row = $check->row($id, $title, $seen, $settings, []);
            if ($row !== null) {
                return $row;
            }
        }

        $tags = self::isOn($settings, 'sitemap_tags');
        if (!$tags && !HealthTrees::switchedOn($settings, HealthTree::READS_THE_NEWS_FILE)) {
            return new HealthRow(
                $id,
                Verdict::OFF,
                $title,
                self::isOn($settings, 'enable_sitemap') ? 'COM_AIBOOST_HEALTH_EMPTIED_NEITHER' : HealthRow::OFF_WHOLE
            );
        }

        $sitemap = $seen->get(Artefacts::SITEMAP);
        if (self::tagsEmptied($settings)) {
            return new HealthRow($id, Verdict::WARN, $title, 'COM_AIBOOST_HEALTH_EMPTIED_TAGS', [], '', $sitemap->url);
        }

        return new HealthRow($id, Verdict::PASS, $title, 'COM_AIBOOST_HEALTH_EMPTIED_NONE', [], '', $sitemap->url);
    }

    private static function missing(string $group, string $title, Artefact $file, string $missingKey, SiteReach $reach, string $path): HealthRow
    {
        return $reach->plainAddresses()
            ? new HealthRow($group, Verdict::FAIL, $title, SiteReach::PLAIN_ADDRESSES_KEY, ['file' => $path], '', $file->url)
            : new HealthRow($group, Verdict::FAIL, $title, $missingKey, [], '', $file->url);
    }

    /**
     * Tag pages are asked for in the sitemap while Indexing hides every one of them.
     *
     * @param array<string,mixed> $settings
     */
    public static function tagsEmptied(array $settings): bool
    {
        return self::isOn($settings, 'sitemap_tags') && self::isOn($settings, 'noindex_tag');
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function robotsTxt(string $group, Artefact $robots, array $settings, bool $writable, SiteReach $reach): HealthRow
    {
        $title = self::titleOf($group);

        if (!self::isOn($settings, 'enable_robots')) {
            return !$writable && $robots->isSeen() && ManagedBlock::has($robots->body())
                ? new HealthRow(
                    $group,
                    Verdict::FAIL,
                    $title,
                    self::ROBOTS_NOT_WRITABLE,
                    [],
                    self::managedBlockMarker($robots->body()),
                    $robots->url
                )
                : self::off($group, $title, $robots, $settings, 'enable_robots');
        }
        if ($reach->robotsUnread()) {
            return new HealthRow($group, Verdict::FAIL, $title, SiteReach::ROBOTS_UNREAD_KEY, [], $reach->rootRobotsLines(), $robots->url);
        }
        if (!$robots->wasLookedAt()) {
            return self::unseen($group, $title, $robots);
        }
        if (!$robots->isSeen()) {
            return self::robotsNotWritable(
                self::missing($group, $title, $robots, 'COM_AIBOOST_HEALTH_ROBOTS_MISSING', $reach, '/robots.txt'),
                $writable
            );
        }

        $truth = RobotsTruth::fromFile($robots->body());
        if (!$truth->hasManagedBlock()) {
            return self::robotsNotWritable(new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_ROBOTS_NO_BLOCK',
                [],
                PageWriters::snippet($robots->body()),
                $robots->url
            ), $writable);
        }

        $disagreements = CloudflarePartRow::leftForAiBoost($truth->disagreements(self::asStringMap($settings)));
        if ($disagreements !== []) {
            [$verdict] = $disagreements[0];

            return self::robotsNotWritable(new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_ROBOTS_DISAGREES',
                ['count' => (string) \count($disagreements)],
                $verdict->rule,
                $robots->url
            ), $writable);
        }

        return new HealthRow(
            $group,
            Verdict::PASS,
            $title,
            'COM_AIBOOST_HEALTH_ROBOTS_OK',
            [],
            self::managedBlockMarker($robots->body()),
            $robots->url
        );
    }

    private static function robotsNotWritable(HealthRow $row, bool $writable): HealthRow
    {
        return $writable ? $row : new HealthRow(
            $row->id,
            Verdict::FAIL,
            $row->titleKey,
            self::ROBOTS_NOT_WRITABLE,
            [],
            $row->evidence,
            $row->url
        );
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<string> $heldByFiles
     * @phpstan-param array<string,string> $namedWriters
     */
    private static function sitemapServed(string $group, Artefacts $seen, array $settings, array $heldByFiles, array $namedWriters, SiteReach $reach): HealthRow
    {
        $title   = self::titleOf($group);
        $sitemap = $seen->get(Artefacts::SITEMAP);

        if (!self::isOn($settings, 'enable_sitemap')) {
            return self::off($group, $title, $sitemap, $settings, 'enable_sitemap');
        }
        if (!$sitemap->wasLookedAt()) {
            return self::unseen($group, $title, $sitemap);
        }
        if (!$sitemap->isSeen()) {
            return self::missing($group, $title, $sitemap, self::SITEMAP_MISSING, $reach, '/sitemap.xml');
        }
        if (!Marker::signsSitemap($sitemap->body()) && self::heldByAFile(Artefacts::SITEMAP, $heldByFiles)) {
            return self::fileHolds($group, $title, $sitemap, Artefacts::SITEMAP);
        }

        if (!self::looksLikeSitemap($sitemap->body())) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_SITEMAP_NOT_XML',
                [],
                PageWriters::snippet($sitemap->body()),
                $sitemap->url
            );
        }
        if (!Marker::signsSitemap($sitemap->body())) {
            return self::anotherServes($group, $title, $sitemap, $namedWriters[Artefacts::SITEMAP] ?? '');
        }

        $locs  = SitemapFacts::isIndex($sitemap->body()) ? self::parts($sitemap->body()) : self::locs($sitemap->body());
        $count = \count($locs);
        if (SitemapFacts::isIndex($sitemap->body())) {
            $count  = 0;
            $counts = [];
            foreach (array_keys($locs) as $i) {
                $child = $seen->get(Artefacts::SITEMAP_CHILD_PREFIX . $i);
                if ($child->reason === HealthRun::LEFT_FOR_THE_SAMPLE) {
                    continue;
                }
                if ($child->wasLookedAt() && !$child->isSeen()) {
                    return new HealthRow(
                        $group,
                        Verdict::FAIL,
                        $title,
                        'COM_AIBOOST_HEALTH_SITEMAP_CHILD_MISSING',
                        ['url' => $child->url],
                        '',
                        $child->url
                    );
                }
                if (!$child->isSeen()) {
                    return self::unseen($group, $title, $child);
                }
                $counts[$i] = \count(self::locs($child->body()));
                $count     += $counts[$i];
            }
            $last = \count($locs) - 1;
            if (\count($counts) < \count($locs) && isset($counts[0], $counts[$last])) {
                $count = $counts[0] * $last + $counts[$last];
            }
        }

        return new HealthRow(
            $group,
            Verdict::PASS,
            $title,
            'COM_AIBOOST_HEALTH_SITEMAP_OK',
            ['count' => (string) $count],
            '',
            $sitemap->url
        );
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function sitemapSef(string $group, Artefacts $seen, array $settings, SiteReach $reach): ?HealthRow
    {
        $title   = self::titleOf($group);
        $sitemap = $seen->get(Artefacts::SITEMAP);

        if (!self::isOn($settings, 'enable_sitemap')) {
            return self::off($group, $title, $sitemap, $settings, 'enable_sitemap');
        }
        if ($reach->listsNoContent()) {
            return new HealthRow($group, Verdict::FAIL, $title, SiteReach::NO_CONTENT_KEY, [], '', $sitemap->url);
        }
        if (!$sitemap->wasLookedAt()) {
            return self::unseen($group, $title, $sitemap);
        }
        if (!$sitemap->isSeen()) {
            return new HealthRow($group, Verdict::FAIL, $title, self::SITEMAP_MISSING, [], '', $sitemap->url);
        }
        if (!Marker::signsSitemap($sitemap->body())) {
            return null;
        }

        $locs = self::pages($seen);
        if ($locs === [] && !self::everyChildRead($seen)) {
            return null;
        }
        if ($locs === []) {
            return new HealthRow($group, Verdict::FAIL, $title, 'COM_AIBOOST_HEALTH_SITEMAP_EMPTY', [], '', $sitemap->url);
        }

        $raw = array_values(array_filter($locs, static fn (string $u): bool => self::isNonSef($u)));
        if ($raw !== []) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_SITEMAP_SEF_BAD',
                ['count' => (string) \count($raw), 'total' => (string) \count($locs)],
                $raw[0],
                $sitemap->url
            );
        }

        return null;
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function sitemapUrls(string $group, Artefacts $seen, array $settings): ?HealthRow
    {
        $title = self::titleOf($group);

        if (!self::isOn($settings, 'enable_sitemap')) {
            return self::off($group, $title, Artefact::notLookedAt(), $settings, 'enable_sitemap');
        }
        $sitemap = $seen->get(Artefacts::SITEMAP);
        if ($sitemap->isSeen() && !Marker::signsSitemap($sitemap->body())) {
            return null;
        }

        $samples = $seen->samples();
        if ($samples === []) {
            return self::unseen($group, $title, Artefact::notLookedAt());
        }

        $looked = array_values(array_filter($samples, static fn (Artefact $a): bool => $a->wasLookedAt()));
        if ($looked === []) {
            return self::unseen($group, $title, $samples[0]);
        }

        $bad = array_values(array_filter($looked, static fn (Artefact $a): bool => !$a->isSeen()));
        if ($bad !== []) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_SITEMAP_URLS_BAD',
                ['count' => (string) \count($bad), 'total' => (string) \count($looked)],
                $bad[0]->url,
                ''
            );
        }

        return null;
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<string> $heldByFiles
     * @phpstan-param array<string,string> $namedWriters
     */
    private static function llmsTxt(string $group, Artefact $llms, array $settings, SiteReach $reach, array $heldByFiles = [], array $namedWriters = []): HealthRow
    {
        $title = self::titleOf($group);

        if (!self::isOn($settings, 'enable_llms')) {
            return self::unlessStillServing(
                self::off($group, $title, $llms, $settings, 'enable_llms'),
                HealthTrees::switchedOn($settings, HealthTree::SERVES_THE_FULL_GUIDE),
                new HealthRow($group, Verdict::OFF, $title, HealthRow::OFF_PART, ['part' => (string) Registry::find('enable_llms')?->labelKey], '', $llms->url)
            );
        }
        if ($reach->plainAddresses() && $llms->wasLookedAt() && !$llms->isSeen()) {
            return self::missing($group, $title, $llms, 'COM_AIBOOST_HEALTH_LLMS_MISSING', $reach, '/llms.txt');
        }
        if ($reach->listsNoContent() && !self::isOn($settings, 'enable_sitemap')) {
            return new HealthRow($group, Verdict::FAIL, $title, SiteReach::NO_CONTENT_KEY, [], '', $llms->url);
        }
        if (!$llms->wasLookedAt()) {
            return self::unseen($group, $title, $llms);
        }
        if (!$llms->isSeen()) {
            return self::missing($group, $title, $llms, 'COM_AIBOOST_HEALTH_LLMS_MISSING', $reach, '/llms.txt');
        }
        if (!Marker::signsGuide($llms->body()) && self::heldByAFile(Artefacts::LLMS, $heldByFiles)) {
            return self::fileHolds($group, $title, $llms, Artefacts::LLMS);
        }
        if (trim($llms->body()) === '') {
            return new HealthRow($group, Verdict::FAIL, $title, 'COM_AIBOOST_HEALTH_LLMS_EMPTY', [], '', $llms->url);
        }
        if (!Marker::signsGuide($llms->body())) {
            return self::anotherServes($group, $title, $llms, $namedWriters[Artefacts::LLMS] ?? '');
        }

        return new HealthRow(
            $group,
            Verdict::PASS,
            $title,
            'COM_AIBOOST_HEALTH_LLMS_OK',
            [],
            PageWriters::snippet($llms->body()),
            $llms->url
        );
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function shareImage(string $group, Artefact $page, Artefact $image, array $settings): ?HealthRow
    {
        $title = self::titleOf($group);

        if (!self::isOn($settings, 'enable_opengraph')) {
            return self::off($group, $title, $image, $settings, 'enable_opengraph');
        }
        if (!$page->wasLookedAt()) {
            return self::unseen($group, $title, $page);
        }
        if ($page->answered404()) {
            return self::saysAnswered404($group, $title, $page, self::HOME_PAGE_ANSWERED_404);
        }

        $declared = self::ogImage($page->body());
        if ($declared === '') {
            return new HealthRow($group, Verdict::FAIL, $title, 'COM_AIBOOST_HEALTH_SHARE_IMAGE_NONE', [], '', $page->url);
        }
        if (!$image->wasLookedAt()) {
            return self::unseen($group, $title, $image);
        }
        if (!$image->isSeen()) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_SHARE_IMAGE_UNREACHABLE',
                ['status' => (string) ($image->http ?? 0)],
                $declared,
                $image->url
            );
        }

        return null;
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function masterOutput(array $settings, Artefact $page): HealthRow
    {
        $title = 'COM_AIBOOST_HEALTH_MASTER';

        if (!$page->wasLookedAt()) {
            return self::unseen('master_output', $title, $page);
        }

        if (MasterSwitch::isSilent($settings)) {
            return new HealthRow('master_output', Verdict::WARN, $title, 'COM_AIBOOST_HEALTH_MASTER_SILENT', [], '', $page->url);
        }

        if (self::nothingIsSwitchedOn($settings)) {
            return new HealthRow('master_output', Verdict::WARN, $title, 'COM_AIBOOST_HEALTH_MASTER_NOTHING_ON', [], '', $page->url);
        }

        return new HealthRow('master_output', Verdict::PASS, $title, 'COM_AIBOOST_HEALTH_MASTER_LIVE', [], '', $page->url);
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function nothingIsSwitchedOn(array $settings): bool
    {
        foreach (Registry::all() as $field) {
            if ($field->type !== 'toggle' || strncmp($field->key, 'enable_', 7) !== 0) {
                continue;
            }
            if (self::isOn($settings, $field->key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function socialTags(string $group, Artefact $page, array $settings, PageWriters $writers): HealthRow
    {
        return self::pageFamily(
            $group,
            $page,
            $settings,
            $writers,
            PageWriters::SOCIAL,
            'enable_opengraph',
            'COM_AIBOOST_HEALTH_SOCIAL_OK',
            'COM_AIBOOST_HEALTH_SOCIAL_NONE',
            self::HOME_PAGE_ANSWERED_404
        );
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function twitterCards(string $group, Artefact $page, array $settings, PageWriters $writers): HealthRow
    {
        return self::pageFamily(
            $group,
            $page,
            $settings,
            $writers,
            PageWriters::TWITTER,
            'enable_twitter_cards',
            'COM_AIBOOST_HEALTH_TWITTER_OK',
            'COM_AIBOOST_HEALTH_TWITTER_NONE',
            self::HOME_PAGE_ANSWERED_404
        );
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function contentSignals(string $group, Artefact $robots, array $settings): ?HealthRow
    {
        $title = self::titleOf($group);

        if (!self::isOn($settings, 'enable_content_signals')) {
            return self::off($group, $title, $robots, $settings, 'enable_content_signals');
        }
        if (!ContentSignals::isStated($settings)) {
            return new HealthRow($group, Verdict::OFF, $title, 'COM_AIBOOST_HEALTH_SIGNALS_UNSTATED', [], '', $robots->url);
        }
        if (!$robots->wasLookedAt()) {
            return self::unseen($group, $title, $robots);
        }
        if (!$robots->isSeen()) {
            return new HealthRow($group, Verdict::FAIL, $title, 'COM_AIBOOST_HEALTH_ROBOTS_MISSING', [], '', $robots->url);
        }

        $field = preg_quote(ContentSignals::FIELD, '/');
        if (preg_match('/^\s*' . $field . '\s*:\s*.+$/mi', $robots->body()) !== 1) {
            return new HealthRow(
                $group,
                Verdict::FAIL,
                $title,
                'COM_AIBOOST_HEALTH_SIGNALS_NONE',
                [],
                '',
                $robots->url
            );
        }

        return null;
    }

    /**
     * @param array<string,mixed> $settings
     */
    public static function pageFamily(
        string $group,
        Artefact $page,
        array $settings,
        PageWriters $writers,
        string $family,
        string $switch,
        string $okKey,
        string $noneKey,
        string $answered404Key
    ): HealthRow {
        $title = self::titleOf($group);

        if (!self::isOn($settings, $switch)) {
            return self::off($group, $title, $page, $settings, $switch);
        }
        if (!$page->wasLookedAt()) {
            return self::unseen($group, $title, $page);
        }
        if ($page->answered404()) {
            return self::saysAnswered404($group, $title, $page, $answered404Key);
        }

        $found = $writers->oursCount($family, $page->body(), self::ourBlock($page->body()));
        if ($found < 1) {
            return new HealthRow($group, Verdict::FAIL, $title, $noneKey, [], '', $page->url);
        }

        return new HealthRow($group, Verdict::PASS, $title, $okKey, ['count' => (string) $found], '', $page->url);
    }

    public static function saysAnswered404(string $id, string $titleKey, Artefact $page, string $messageKey): HealthRow
    {
        return new HealthRow($id, Verdict::FAIL, $titleKey, $messageKey, ['url' => $page->url], '', $page->url);
    }

    /** @phpstan-param list<string> $heldByFiles */
    private static function heldByAFile(string $artefact, array $heldByFiles): bool
    {
        return \in_array(FileSetAside::addressOf($artefact), $heldByFiles, true);
    }

    private static function fileHolds(string $group, string $title, Artefact $file, string $artefact): HealthRow
    {
        return new HealthRow(
            $group,
            Verdict::WARN,
            $title,
            self::FILE_HELD,
            ['file' => FileSetAside::addressOf($artefact)],
            PageWriters::snippet($file->body()),
            $file->url
        );
    }

    public static function anotherServes(string $group, string $title, Artefact $file, string $listed = ''): HealthRow
    {
        $marked = WriterMarks::ofFile($file);
        [$sentence, $params] = WriterMarks::sentence($marked !== '' ? $marked : $listed, EitherOr::ANOTHER_SERVES, EitherOr::NAMED_SERVES);

        return new HealthRow(
            $group,
            Verdict::WARN,
            $title,
            $sentence,
            $params,
            PageWriters::snippet($file->body()),
            $file->url
        );
    }

    public static function unseen(string $id, string $titleKey, Artefact $artefact): HealthRow
    {
        return new HealthRow(
            $id,
            Verdict::COULD_NOT_CONFIRM,
            $titleKey,
            match ($artefact->reason) {
                \AiBoost\V1\Core\Http\SelfFetch::TIMED_OUT => 'COM_AIBOOST_HEALTH_TOO_SLOW',
                HealthRun::OUT_OF_TIME                      => 'COM_AIBOOST_HEALTH_OUT_OF_TIME',
                default                                     => 'COM_AIBOOST_HEALTH_COULD_NOT_LOOK',
            },
            ['reason' => $artefact->reason],
            '',
            $artefact->url
        );
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     */
    public static function off(
        string $id,
        string $titleKey,
        Artefact $artefact,
        array $settings,
        string $gatedOn = ''
    ): HealthRow {
        $blamed = self::responsibleFor($settings, $gatedOn);

        if ($blamed === MasterSwitch::KEY) {
            return new HealthRow($id, Verdict::OFF, $titleKey, HealthRow::OFF_MASTER, [], '', $artefact->url);
        }

        $field = $blamed === '' ? null : Registry::find($blamed);

        if ($field === null || !OutputGroups::has($id) || $blamed === OutputGroups::primary($id)) {
            return new HealthRow($id, Verdict::OFF, $titleKey, HealthRow::OFF_WHOLE, [], '', $artefact->url);
        }

        return new HealthRow(
            $id,
            Verdict::OFF,
            $titleKey,
            HealthRow::OFF_PART,
            ['part' => $field->labelKey],
            '',
            $artefact->url
        );
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     */
    private static function responsibleFor(array $settings, string $key): string
    {
        if ($key === '') {
            return '';
        }
        if (MasterSwitch::isSilent($settings)) {
            return MasterSwitch::KEY;
        }

        $chain = [];
        $at    = $key;
        while ($at !== '' && !\in_array($at, $chain, true)) {
            $chain[] = $at;
            $parent  = Registry::find($at)?->dependsOn;
            $at      = ($parent === null || $parent === $at) ? '' : $parent;
        }

        foreach (array_reverse($chain) as $candidate) {
            if (!self::valueIsOn($settings, $candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     */
    private static function valueIsOn(array $settings, string $key): bool
    {
        $raw = $settings[$key] ?? Registry::find($key)?->default;

        return $raw !== null && self::truthy($raw);
    }

    public static function truthy(mixed $raw): bool
    {
        return !\in_array(\is_scalar($raw) ? (string) $raw : '', ['', '0', 'false', 'off', 'no'], true);
    }

    public static function ourBlock(string $html): string
    {
        $out = '';
        foreach (self::ourBlockBounds($html) as [$from, $to]) {
            $out .= substr($html, $from, $to - $from);
        }

        return $out;
    }

    public static function withoutOurBlock(string $html): string
    {
        $out    = '';
        $cursor = 0;
        foreach (self::ourBlockBounds($html) as [$from, $to]) {
            $out .= substr($html, $cursor, $from - $cursor);
            $cursor = $to;
        }

        return $out . substr($html, $cursor);
    }

    /**
     * @return list<array{0:int,1:int}>
     */
    private static function ourBlockBounds(string $html): array
    {
        $mask = self::maskRawText($html);

        $found = [];

        $from = 0;
        while (($start = strpos($mask, Marker::blockStart(), $from)) !== false) {
            $end = strpos($mask, Marker::blockEnd(), $start);
            if ($end === false) {
                break;
            }
            $start   = Marker::openingStart($mask, Marker::namedStartsBefore($mask, $start, $end), $end);
            $stop    = $end + \strlen(Marker::blockEnd());
            $found[] = [$start, $stop];
            $from    = $stop;
        }

        $from = 0;
        $open = Marker::QUIET_START_OPEN;
        while (($start = strpos($mask, $open, $from)) !== false) {
            $startEnd = strpos($mask, '-->', $start + \strlen($open));
            if ($startEnd === false) {
                break;
            }
            $end = strpos($mask, Marker::QUIET_END, $startEnd);
            if ($end === false) {
                break;
            }
            $candidates = Marker::quietStartsBefore($mask, $start, $startEnd + \strlen('-->'), $end);
            $start   = Marker::openingStart($mask, $candidates, $end);
            $stop    = $end + \strlen(Marker::QUIET_END);
            $found[] = [$start, $stop];
            $from    = $stop;
        }

        usort($found, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $clean = [];
        $cursor = 0;
        foreach ($found as [$from, $to]) {
            if ($from < $cursor) {
                continue;
            }
            $clean[] = [$from, $to];
            $cursor  = $to;
        }

        return $clean;
    }

    private const RAW_TEXT_ELEMENTS = ['script', 'style', 'textarea', 'title', 'noscript'];

    private static function maskRawText(string $html): string
    {
        $blank = static fn (string $s): string => str_repeat(' ', \strlen($s));

        foreach (self::RAW_TEXT_ELEMENTS as $tag) {
            $html = (string) preg_replace_callback(
                '#(<' . $tag . '\b[^>]*>)(.*?)(</' . $tag . '\s*>|$)#is',
                static fn (array $m): string => $m[1] . $blank($m[2]) . $m[3],
                $html
            );
        }

        return (string) preg_replace_callback(
            '#<[a-zA-Z][a-zA-Z0-9:._-]*(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>#s',
            static fn (array $m): string => (string) preg_replace_callback(
                '#"[^"]*"|\'[^\']*\'#s',
                static fn (array $v): string => $v[0][0] . $blank(substr($v[0], 1, -1)) . $v[0][0],
                $m[0]
            ),
            $html
        );
    }

    private static function liveMarkup(string $html): string
    {
        return HeadFacts::liveMarkup($html);
    }

    private static function attr(string $tag, string $name): ?string
    {
        return HeadFacts::attr($tag, $name);
    }

    /**
     * @return list<string>
     */
    private static function jsonLdBlocks(string $html): array
    {
        $found = [];
        if (preg_match_all('#<script\b([^>]*)>(.*?)</script\s*>#is', $html, $m, PREG_SET_ORDER) >= 1) {
            foreach ($m as $script) {
                $type = self::attr('<script' . $script[1] . '>', 'type');
                if ($type === null || stripos($type, 'application/ld+json') === false) {
                    continue;
                }
                $body = trim($script[2]);
                if ($body !== '') {
                    $found[] = $body;
                }
            }
        }

        return $found;
    }

    /**
     * @param array<mixed> $decoded
     * @return list<string>
     */
    private static function typesIn(array $decoded): array
    {
        $out = [];
        foreach ($decoded as $key => $value) {
            if ($key === '@type') {
                foreach ((array) $value as $type) {
                    if (is_scalar($type)) {
                        $out[] = (string) $type;
                    }
                }
                continue;
            }
            if (is_array($value)) {
                $out = array_merge($out, self::typesIn($value));
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private static function canonicalHrefs(string $html): array
    {
        return HeadFacts::canonicalHrefs($html);
    }

    /**
     * @return list<string>
     */
    private static function metaRobots(string $html): array
    {
        return HeadFacts::metaRobots($html);
    }

    private static function hidesPage(string $content): bool
    {
        return HeadFacts::hidesPage($content);
    }

    private static function ogImage(string $html): string
    {
        if (preg_match_all('#<meta\b[^>]*>#i', self::liveMarkup($html), $tags) >= 1) {
            foreach ($tags[0] as $tag) {
                $property = self::attr($tag, 'property') ?? self::attr($tag, 'name');
                if ($property === null || strtolower(trim($property)) !== 'og:image') {
                    continue;
                }
                $content = self::attr($tag, 'content');
                if ($content !== null && $content !== '') {
                    return $content;
                }
            }
        }

        return '';
    }

    private static function managedBlockMarker(string $file): string
    {
        foreach (preg_split('/\r\n|\r|\n/', $file) ?: [] as $line) {
            $text = trim($line);
            if (\in_array($text, array_column(ManagedBlock::fences(), 0), true)) {
                return $text;
            }
        }

        return '';
    }

    public static function looksLikeSitemap(string $xml): bool
    {
        return SitemapFacts::isSitemap($xml);
    }

    /**
     * @return list<string>
     */
    public static function locs(string $xml): array
    {
        return SitemapFacts::locs($xml);
    }

    /**
     * @phpstan-return list<string>
     */
    public static function parts(string $index): array
    {
        $news = HealthTrees::address(HealthTree::READS_THE_NEWS_FILE);

        return array_values(array_filter(
            self::locs($index),
            static fn (string $loc): bool => $news === '' || (string) parse_url($loc, PHP_URL_PATH) !== '/' . $news
        ));
    }

    /**
     * @phpstan-return list<string>
     */
    public static function pages(Artefacts $seen): array
    {
        $sitemap = $seen->get(Artefacts::SITEMAP);
        if (!$sitemap->isSeen()) {
            return [];
        }

        if (!SitemapFacts::isIndex($sitemap->body())) {
            return self::locs($sitemap->body());
        }

        $pages = [];
        foreach (array_keys(self::parts($sitemap->body())) as $i) {
            $child = $seen->get(Artefacts::SITEMAP_CHILD_PREFIX . $i);
            if ($child->isSeen() && !SitemapFacts::isIndex($child->body())) {
                array_push($pages, ...self::locs($child->body()));
            }
        }

        return $pages;
    }

    private static function everyChildRead(Artefacts $seen): bool
    {
        $sitemap = $seen->get(Artefacts::SITEMAP);
        if (!SitemapFacts::isIndex($sitemap->body())) {
            return true;
        }
        foreach (array_keys(self::parts($sitemap->body())) as $i) {
            $child = $seen->get(Artefacts::SITEMAP_CHILD_PREFIX . $i);
            if (!$child->isSeen() && $child->reason !== HealthRun::LEFT_FOR_THE_SAMPLE) {
                return false;
            }
        }

        return true;
    }

    private static function isNonSef(string $url): bool
    {
        $query = (string) parse_url($url, PHP_URL_QUERY);

        return $query !== '' && preg_match('/(^|&)option=com_/i', $query) === 1;
    }

    /**
     * @param array<string,mixed> $settings
     */
    public static function isOn(array $settings, string $key): bool
    {

        if (MasterSwitch::isSilent($settings)) {
            return false;
        }

        $parent = Registry::find($key)?->dependsOn;
        if ($parent !== null && $parent !== $key) {
            $parentRaw = $settings[$parent] ?? (Registry::find($parent)?->default ?? '');
            if (!self::truthy($parentRaw)) {
                return false;
            }
        }

        $raw = $settings[$key] ?? null;

        return $raw !== null && self::truthy($raw);
    }

    /**
     * @param array<string,mixed> $settings
     * @return array<string,mixed>
     */
    private static function asStringMap(array $settings): array
    {
        return $settings;
    }

    private static function sameAddress(string $a, string $b): bool
    {
        return HeadFacts::sameAddress($a, $b);
    }

    public static function unlessStillServing(HealthRow $off, bool $stillServing, HealthRow $instead): HealthRow
    {
        return $off->messageKey === HealthRow::OFF_WHOLE && $stillServing ? $instead : $off;
    }
}
