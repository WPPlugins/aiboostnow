<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Extensions\ExtensionTargets;
use AiBoost\V1\Core\Served\SiteReach;

defined('ABSPATH') or die;

final class HealthSite
{
    /**
     * @phpstan-param string $root the address the run reads the site at
     * @phpstan-param \Closure(array<string,mixed>):ExtensionSlots $slots the extensions bound to what the site publishes
     * @phpstan-param \Closure(array<string,mixed>, ExtensionSlots):string $articleWithCopy the address of a page that has an AI copy
     * @phpstan-param \Closure():?ExtensionTargets $targets what the extensions could serve on this site, null where the host has none to suggest
     * @phpstan-param \Closure(array<string,mixed>):SiteReach $reach
     * @phpstan-param \Closure():array<string,list<string>> $writing artefact => the other writers the host lists as active, empty where the host names writers only by their marks
     */
    public function __construct(
        public readonly string $root,
        public readonly SiteLanguage $language,
        public readonly bool $robotsWritable,
        public readonly bool $forcesHttps,
        public readonly \Closure $slots,
        public readonly \Closure $articleWithCopy,
        public readonly \Closure $targets,
        public readonly \Closure $reach,
        public readonly \Closure $writing
    ) {
    }
}
