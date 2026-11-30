<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;

defined('ABSPATH') or die;

return new Organ(
    name: 'analytics',
    fill: static function (WordPressContainer $container): bool {
        try {
            $container->box4()?->apply($container->delivery()->head(), $container->delivery()->body(), $container->text());
        } catch (\Throwable $fault) {
            $container->recordFault('template_include', $fault);
        }

        return false;
    },
);
