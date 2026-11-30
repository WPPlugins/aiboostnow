<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Settings\ResetTarget;
use AiBoost\V1\Core\Settings\SettingsReset;
use AiBoost\V1\Core\Task\Handlers\ResetAll;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressOwnerValues;
use AiBoost\V1\WordPress\WordPressTask;

defined('ABSPATH') or die;

return new Organ(
    name: 'reset',
    reset: [
        ResetTarget::ARTICLE_FIELDS => static function (WordPressContainer $container): void {
            (new WordPressOwnerValues($container->db))->deleteAll();
        },
    ],
    tasks: [
        'reset.all' => WordPressTask::writes(static fn (WordPressContainer $container, TaskRequest $request): array => (new ResetAll(
            static fn (): SettingsReset => new SettingsReset($container->settingsStore(), $container->settingsReset(), $container->settingsWrite())
        ))->answer($request)),
    ],
);
