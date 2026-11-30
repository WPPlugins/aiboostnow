<?php

/**
 * @package     AiBoost\V1\Core\Text
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Text;

defined('ABSPATH') or die;

final class SiteName
{
    public static function of(OwnerTextPort $owner, string $hostSiteName): OwnerValue|ContentValue|null
    {
        return $owner->forField('site_name')
            ?? ContentValue::orNull('site', 0, 'site_name', $hostSiteName);
    }
}
