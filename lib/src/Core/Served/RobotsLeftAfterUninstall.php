<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

use AiBoost\V1\Core\Host\HostFacts;

defined('ABSPATH') or die;

final class RobotsLeftAfterUninstall
{
    public static function warning(PublishOutcome $outcome): ?string
    {
        $why = match ($outcome->state) {
            PublishOutcome::NOT_WRITABLE => 'the host does not let ' . HostFacts::cmsName() . ' write the file',
            PublishOutcome::FAILED       => 'the write did not complete',
            PublishOutcome::UNREADABLE   => 'the file could not be read',
            default                      => null,
        };
        if ($why === null) {
            return null;
        }

        $product = HostFacts::signingName();

        return 'AI Boost\'s lines may still be in robots.txt: ' . $why
            . '. Delete every line from "# BEGIN ' . $product . '" to "# END ' . $product . '" by hand.';
    }
}
