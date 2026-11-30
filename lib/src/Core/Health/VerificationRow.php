<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Box4\VerificationTags;
use AiBoost\V1\Core\Page\HeadFacts;

defined('ABSPATH') or die;

final class VerificationRow
{
    public const ID = 'verification';

    private const TITLE = 'COM_AIBOOST_HEALTH_VERIFICATION_TITLE';

    private const BOTH_ENGINES = 'COM_AIBOOST_HEALTH_VERIFICATION_BOTH_ENGINES';

    private const REPORTS = [
        ['labelKey' => 'COM_AIBOOST_HEALTH_LINK_GOOGLE_AI_REPORT', 'href' => 'https://search.google.com/search-console/performance/search-analytics/ai'],
        ['labelKey' => 'COM_AIBOOST_HEALTH_LINK_BING_AI_REPORT', 'href' => 'https://aka.ms/BWTAIpref'],
    ];

    /** @phpstan-param array<string,mixed> $settings */
    public static function read(Artefact $page, array $settings): HealthRow
    {
        return self::verdictOn($page, $settings)->withLinks(self::REPORTS);
    }

    /** @phpstan-param array<string,mixed> $settings */
    private static function verdictOn(Artefact $page, array $settings): HealthRow
    {
        if (!HealthRows::isOn($settings, VerificationTags::SETTING)) {
            return HealthRows::off(self::ID, self::TITLE, $page, $settings, VerificationTags::SETTING);
        }

        $codes = [];
        foreach (VerificationTags::ENGINES as $name => $engine) {
            $lines = VerificationTags::lines((string) ($settings[$engine['codes']] ?? ''));
            if ($lines !== []) {
                $codes[$name] = $lines;
            }
        }

        if ($codes === []) {
            return new HealthRow(self::ID, Verdict::OFF, self::TITLE, 'COM_AIBOOST_HEALTH_VERIFICATION_NONE', [], '', $page->url);
        }
        if ($page->answered404()) {
            return HealthRows::saysAnswered404(self::ID, self::TITLE, $page, HealthRows::HOME_PAGE_ANSWERED_404);
        }
        if (!$page->isSeen()) {
            return HealthRows::unseen(self::ID, self::TITLE, $page);
        }

        $missing = [];
        foreach ($codes as $name => $lines) {
            if (array_diff($lines, HeadFacts::metaContents($page->body(), VerificationTags::ENGINES[$name]['meta'])) !== []) {
                $missing[] = $name;
            }
        }

        return $missing !== []
            ? new HealthRow(self::ID, Verdict::FAIL, self::TITLE, 'COM_AIBOOST_HEALTH_VERIFICATION_MISSING', ['engine' => self::named($missing)], '', $page->url)
            : new HealthRow(self::ID, Verdict::PASS, self::TITLE, 'COM_AIBOOST_HEALTH_VERIFICATION_OK', ['engines' => self::named(array_keys($codes))], '', $page->url);
    }

    /** @phpstan-param list<string> $engines */
    private static function named(array $engines): string
    {
        return \count($engines) === 1 ? $engines[0] : self::BOTH_ENGINES;
    }
}
