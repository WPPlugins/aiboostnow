<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Served\SiteReach;
use AiBoost\V1\Core\Settings\OutputGroups;

defined('ABSPATH') or die;

final class EitherOr
{
    public const ONLY_US = 'COM_AIBOOST_HEALTH_WRITERS_ONLY_US';

    public const ALSO_UNKNOWN = 'COM_AIBOOST_HEALTH_WRITERS_ALSO_UNKNOWN';

    public const ALSO_NAMED = 'COM_AIBOOST_HEALTH_WRITERS_ALSO_NAMED';

    public const NOT_US = 'COM_AIBOOST_HEALTH_WRITERS_NOT_US';

    public const US_UNPROVEN = 'COM_AIBOOST_HEALTH_WRITERS_US_UNPROVEN';

    public const US_SERVES = 'COM_AIBOOST_HEALTH_WRITERS_US_SERVES';

    public const ANOTHER_SERVES = 'COM_AIBOOST_HEALTH_ANOTHER_SERVES_FILE';

    public const NAMED_SERVES = 'COM_AIBOOST_HEALTH_NAMED_SERVES_FILE';

    /**
     * @var array<string,list<string>> group id => PageWriters families
     */
    private const PARTS = [
        'titles'    => [],
        'schema'    => [PageWriters::SCHEMA],
        'social'    => [PageWriters::SOCIAL, PageWriters::TWITTER],
        'sitemap'   => [],
        'aeo'       => [],
        'crawlers'  => [],
        'analytics' => [PageWriters::ANALYTICS],
    ];

    /**
     * @var list<string>
     */
    private const CANNOT_PROVE_SOLE = ['sitemap', 'aeo'];

    /** @var list<string> */
    private const READ_ON_THE_ARTICLE = ['aeo'];

    /** @var list<string> */
    private const CONTESTED_WHEN_LISTED = ['titles'];

    private const SAID_AS_IS = [
        self::ANOTHER_SERVES,
        self::NAMED_SERVES,
        self::ALSO_NAMED,
        HealthRows::FILE_HELD,
        HealthRows::ROBOTS_NOT_WRITABLE,
        HealthRows::HOME_PAGE_ANSWERED_404,
        SharedJsonLdTypes::NAMED,
        SharedJsonLdTypes::UNNAMED,
        SharedHeadTags::NAMED,
        SharedHeadTags::UNNAMED,
        HealthRows::ARTICLE_ANSWERED_404,
        HealthRows::SITEMAP_MISSING,
        SiteReach::ROBOTS_UNREAD_KEY,
        SiteReach::NO_CONTENT_KEY,
        SiteReach::PLAIN_ADDRESSES_KEY,
    ];

    /**
     * @phpstan-param list<HealthRow>    $rows
     * @phpstan-param array<string,bool> $fromFiles artefact => somebody else holds it
     * @phpstan-param array<string,string> $listed artefact => the name key of a writer the host lists for it, said where the bytes name nobody
     * @phpstan-return list<HealthRow>
     */
    public static function apply(
        array $rows,
        array $fromFiles,
        PageWriters $writers,
        array $signed,
        ?PageWriters $articleWriters = null,
        array $holders = [],
        array $listed = []
    ): array {
        $out = [];
        foreach ($rows as $row) {
            $read  = \in_array($row->id, self::READ_ON_THE_ARTICLE, true) ? ($articleWriters ?? $writers) : $writers;
            $out[] = \array_key_exists($row->id, self::PARTS)
                ? self::say($row, self::familiesOf($row->id), $read, $fromFiles, $signed, $holders, $listed)
                : $row;
        }

        return $out;
    }

    /** @phpstan-return list<string> */
    private static function saidAsIs(): array
    {
        $keys = self::SAID_AS_IS;
        foreach (BuiltTrees::answering(SaidAsIsTree::class) as $tree) {
            array_push($keys, ...$tree->saidAsIs());
        }

        return $keys;
    }

    /** @phpstan-return list<string> */
    private static function familiesOf(string $group): array
    {
        $families = self::PARTS[$group];
        foreach (PageWriters::ofTrees() as $family => $writer) {
            if ($writer['group'] === $group) {
                $families[] = $family;
            }
        }

        return $families;
    }

    /**
     * @phpstan-param list<string>       $families  the page families this group writes
     * @phpstan-param array<string,bool> $fromFiles artefact => somebody else holds it
     * @phpstan-param array<string,string> $listed
     */
    private static function say(HealthRow $row, array $families, PageWriters $writers, array $fromFiles, array $signed, array $holders, array $listed = []): HealthRow
    {
        if ($row->isWholeGroupOff()) {
            return $row->saying(self::NOT_US);
        }

        if ($row->verdict === Verdict::OFF) {
            return $row;
        }

        if ($row->verdict === Verdict::COULD_NOT_CONFIRM || \in_array($row->messageKey, self::saidAsIs(), true)) {
            return $row;
        }

        if ($families !== [] && !$writers->canAttribute()) {
            return $row;
        }

        $artefact = (string) (OutputGroups::all()[$row->id]['artefact'] ?? '');

        $contested = ($artefact !== '' && ($fromFiles[$artefact] ?? false))
            || (\in_array($row->id, self::CONTESTED_WHEN_LISTED, true) && ($listed[$artefact] ?? '') !== '');
        $name      = $contested ? ($holders[$artefact] ?? '') : '';
        $quoted    = '';
        foreach ($families as $family) {
            if (!$writers->contested($family)) {
                continue;
            }
            $contested = true;
            $earned    = $writers->nameKey($family);
            $quoted    = $quoted === '' || ($name === '' && $earned !== '') ? $writers->evidence($family) : $quoted;
            $name      = $name !== '' ? $name : $earned;
        }

        if (!$contested && \in_array($row->id, self::CANNOT_PROVE_SOLE, true)) {
            return $row->saying(($signed[$artefact] ?? false) ? self::US_SERVES : self::US_UNPROVEN);
        }

        if (!$contested) {
            return $row->saying(self::ONLY_US);
        }
        if ($name === '') {
            $name = $listed[$artefact] ?? '';
        }

        [$sentence, $params] = WriterMarks::sentence($name, self::ALSO_UNKNOWN, self::ALSO_NAMED);

        return $row->verdict === Verdict::PASS
            ? $row->reSaid($sentence, $params, Verdict::WARN, $quoted)
            : $row->saying($sentence, $params);
    }
}
