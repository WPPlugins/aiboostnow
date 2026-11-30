<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

interface OutputGroupsTree
{
    /** @phpstan-return array<string,array{titleKey:string,switch:string,alsoSilenced:list<string>,artefact:string}> */
    public function outputGroups(): array;

    /** @phpstan-return array<string,list<string>> */
    public function alsoSilenced(): array;
}
