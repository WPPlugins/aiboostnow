<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class ResetTarget
{
    public const SETTINGS_MAIN = 'settings-main';

    public const SETTINGS_HEALTH_RUN = 'settings-health-run';

    public const LOG_ERRORS = 'log-errors';

    public const SCAN_HISTORY = 'scan-history';

    public const PAGE_ANSWERS = 'page-answers';

    public const ARTICLE_FIELDS = 'article-fields';

    public const IMPORT_RECORDS = 'import-records';

    /** @phpstan-return list<string> */
    public static function all(): array
    {
        return [
            self::SETTINGS_MAIN,
            self::SETTINGS_HEALTH_RUN,
            self::LOG_ERRORS,
            self::SCAN_HISTORY,
            self::PAGE_ANSWERS,
            self::ARTICLE_FIELDS,
            self::IMPORT_RECORDS,
        ];
    }

    /** @phpstan-return list<string> */
    public static function takesContent(): array
    {
        return [self::ARTICLE_FIELDS];
    }
}
