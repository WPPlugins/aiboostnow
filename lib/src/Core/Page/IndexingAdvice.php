<?php

/**
 * @package     AiBoost\V1\Core\Page
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Page;

use AiBoost\V1\Core\Box0\RobotsMetaDirectives;

defined('ABSPATH') or die;

final class IndexingAdvice
{
    private const TOGGLE_TYPES = [
        'noindex_search' => PageType::SEARCH,
        'noindex_tag'    => PageType::TAG,
    ];

    public const KEEP_SHOWN = 25;

    /** @var array<string,array{setting:string,reason:string}> */
    public const ARCHIVE_TYPES = [
        'author-archives' => ['setting' => 'noindex_author', 'reason' => 'author_page'],
        'date-archives'   => ['setting' => 'noindex_date', 'reason' => 'date_page'],
    ];

    /**
     * @return array{recommendation:string,setting:?string,reason:string}
     */
    public static function classify(LinkedPage $page): array
    {
        if ($page->type === self::TOGGLE_TYPES['noindex_search']) {
            return ['recommendation' => 'noindex', 'setting' => 'noindex_search', 'reason' => 'search_page'];
        }

        if ($page->type === self::TOGGLE_TYPES['noindex_tag']) {
            return ['recommendation' => 'noindex', 'setting' => 'noindex_tag', 'reason' => 'tag_page'];
        }

        if ($page->group === PageGroup::ACCOUNT) {
            return ['recommendation' => 'noindex', 'setting' => null, 'reason' => 'user_utility'];
        }

        if ($page->group === PageGroup::CONTENT) {
            return ['recommendation' => 'index', 'setting' => null, 'reason' => 'primary_content'];
        }

        return ['recommendation' => 'index', 'setting' => null, 'reason' => 'default_keep'];
    }

    /**
     * @param array<string,mixed> $settings the stored settings blob
     * @param list<array{id:int,title:string,path:string,link:string,robots:string,sef?:string}> $menuItems
     * @return array{types:list<array<string,mixed>>,pages:list<array<string,mixed>>,
     *               keep:list<array<string,mixed>>,keepTotal:int,absent:list<string>,
     *               summary:array{recommended:int,confirmed:int,pending:int}}
     */
    public static function assess(
        array $settings,
        array $menuItems,
        PageGroupsPort $groups,
        string $siteRobots,
        IndexabilityPolicy $policy,
        array $hostTraits = [],
        KeptOutPagesPort ...$keptOut
    ): array {
        $types  = [];
        $absent = [];

        foreach (self::typeCandidates() as $id => $spec) {
            $present = self::typeIsPresent($spec['type'], $groups, $menuItems);
            if (!$present) {
                $absent[] = $id;
                continue;
            }

            $types[] = [
                'id'        => $id,
                'kind'      => 'type',
                'setting'   => $spec['setting'],
                'reason'    => $spec['reason'],
                'confirmed' => (string) ($settings[$spec['setting']] ?? '0') === '1',
            ];
        }

        foreach ($hostTraits as $trait) {
            $archive = self::ARCHIVE_TYPES[$trait->value] ?? null;
            if ($archive === null) {
                continue;
            }
            $types[] = [
                'id'        => $archive['setting'],
                'kind'      => 'type',
                'setting'   => $archive['setting'],
                'reason'    => $archive['reason'],
                'confirmed' => (string) ($settings[$archive['setting']] ?? '0') === '1',
            ];
        }

        $pages = [];
        $keep  = [];
        $seen  = [];
        $kept  = self::keptOutByLink(array_values($keptOut));

        foreach ($menuItems as $item) {
            $path = $policy->addressInLanguage(
                self::normalisePath((string) ($item['path'] ?? '')),
                (string) ($item['sef'] ?? '')
            );
            if ($path === '' || isset($seen[$path])) {
                continue;
            }
            $seen[$path] = true;

            $link    = (string) ($item['link'] ?? '');
            $page    = $groups->pageOf($link);
            $theirs  = $kept[$link] ?? null;
            $verdict = $theirs === null
                ? self::classify($page)
                : ['recommendation' => 'noindex', 'setting' => null, 'reason' => $theirs['reason']];

            $row = [
                'id'        => 'menu:' . (int) ($item['id'] ?? 0),
                'itemId'    => (int) ($item['id'] ?? 0),
                'title'     => (string) ($item['title'] ?? ''),
                'path'      => $path,
                'component' => $page->servedBy,
                'reason'    => $verdict['reason'],
            ];

            if ($verdict['recommendation'] === 'noindex' && $verdict['setting'] === null) {
                $row['kind']         = 'page';
                $own                 = trim((string) ($item['robots'] ?? ''));
                $gives               = $theirs['robots'] ?? '';
                $row['robots']       = $own !== '' ? $own : $gives;
                $row['confirmed']    = self::alreadyNoindexed($row['robots']);
                $row['defaultGives'] = $gives !== '' ? $gives : RobotsChoice::defaultGives(
                    $siteRobots,
                    $policy->rulesIndex($path, $page->type)
                );
                $pages[] = $row;
                continue;
            }

            if ($verdict['recommendation'] === 'index') {
                $row['kind'] = 'keep';
                $keep[]      = $row;
            }
        }

        $actionable = array_merge($types, $pages);
        $confirmed  = 0;
        foreach ($actionable as $row) {
            if (!empty($row['confirmed'])) {
                $confirmed++;
            }
        }

        return [
            'types'     => $types,
            'pages'     => array_values($pages),
            'keep'      => self::cutEachGroup($keep),
            'keepTotal' => \count($keep),
            'absent'    => $absent,
            'summary'   => [
                'recommended' => \count($actionable),
                'confirmed'   => $confirmed,
                'pending'     => \count($actionable) - $confirmed,
            ],
        ];
    }

    /**
     * @phpstan-param list<array<string,mixed>> $keep
     * @phpstan-return list<array<string,mixed>>
     */
    private static function cutEachGroup(array $keep): array
    {
        $groups = [];
        foreach ($keep as $row) {
            $groups[(string) $row['reason']][] = $row;
        }

        $out = [];
        foreach ($groups as $rows) {
            array_push($out, ...\array_slice($rows, 0, self::KEEP_SHOWN));
        }

        return $out;
    }

    /**
     * @phpstan-return array<string,array{reason:string,robots:string}>
     */
    private static function keptOutByLink(array $keptOut): array
    {
        $out = [];
        foreach ($keptOut as $port) {
            foreach ($port->robotsByLink() as $link => $robots) {
                $out[(string) $link] ??= ['reason' => $port->reason(), 'robots' => trim($robots)];
            }
        }

        return $out;
    }

    public static function alreadyNoindexed(string $robots): bool
    {
        return \in_array('noindex', RobotsMetaDirectives::parse($robots), true);
    }

    /**
     * @phpstan-return array<string,array{setting:string,reason:string,type:PageType}>
     */
    private static function typeCandidates(): array
    {
        return [
            'noindex_search' => [
                'setting' => 'noindex_search',
                'reason'  => 'search_page',
                'type'    => self::TOGGLE_TYPES['noindex_search'],
            ],
            'noindex_tag' => [
                'setting' => 'noindex_tag',
                'reason'  => 'tag_page',
                'type'    => self::TOGGLE_TYPES['noindex_tag'],
            ],
        ];
    }

    /**
     * @phpstan-param list<array<string,mixed>> $menuItems
     */
    private static function typeIsPresent(PageType $type, PageGroupsPort $groups, array $menuItems): bool
    {
        if ($groups->offers($type)) {
            return true;
        }

        foreach ($menuItems as $item) {
            if ($groups->pageOf((string) ($item['link'] ?? ''))->type === $type) {
                return true;
            }
        }

        return false;
    }

    private static function normalisePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        return $path === '/' ? $path : rtrim($path, '/');
    }
}
