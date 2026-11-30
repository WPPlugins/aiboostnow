<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

interface HealthTree
{
    public const READS_AN_ARTICLE = 'reads_an_article';

    public const READS_THE_NEWS_FILE = 'reads_the_news_file';

    public const SERVES_THE_FULL_GUIDE = 'serves_the_full_guide';

    public const WRITES_OWNER_CODE = 'writes_owner_code';

    /** @phpstan-return array<string,string> */
    public function healthSwitches(): array;

    /** @phpstan-return array<string,list<HealthCheck>> */
    public function healthChecks(): array;
}
