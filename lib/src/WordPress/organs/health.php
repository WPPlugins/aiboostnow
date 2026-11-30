<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Health\ContentLanguages;
use AiBoost\V1\Core\Health\HealthLastRun;
use AiBoost\V1\Core\Health\HealthSite;
use AiBoost\V1\Core\Health\SiteLanguage;
use AiBoost\V1\Core\Served\RobotsTxt;
use AiBoost\V1\Core\Served\SiteReach;
use AiBoost\V1\Core\Task\Handlers\HealthRunTask;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressAiFiles;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressOtherWritersReader;
use AiBoost\V1\WordPress\WordPressSetAsideFilesInTheSiteRoot;
use AiBoost\V1\WordPress\WordPressSiteFiles;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

return new Organ(
    name: 'health',
    tasks: [
        'health.run' => WordPressTask::reads(static fn (WordPressContainer $container, TaskRequest $request): array => (new HealthRunTask(
            $container->settingsStore(),
            $container->holdSource(),
            new HealthLastRun($container->row(HealthLastRun::ROW_KEY)),
            new WordPressSetAsideFilesInTheSiteRoot(WordPressSiteFiles::siteRoot()),
            new HealthSite(
                root: home_url('/'),
                language: SiteLanguage::of(str_replace('_', '-', get_locale()), ContentLanguages::counted(1)),
                robotsWritable: $container->siteFiles()->isWritable(RobotsTxt::NAME),
                forcesHttps: str_starts_with(home_url('/'), 'https://'),
                slots: static fn (array $settings): ExtensionSlots => $container->extensions(),
                articleWithCopy: static fn (array $settings, ExtensionSlots $slots): string => (new WordPressAiFiles($container))->ai()?->articleWithCopy() ?? '',
                targets: static fn () => $container->extensionTargets(),
                reach: static fn (array $settings): SiteReach => $container->siteReach($settings),
                writing: static fn (): array => WordPressOtherWritersReader::read()
            )
        ))->answer($request)),
    ],
);
