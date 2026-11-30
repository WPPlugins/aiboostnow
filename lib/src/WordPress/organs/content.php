<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Box1\PageWords;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressContainer;

defined('ABSPATH') or die;

return new Organ(
    name: 'content',
    fill: static function (WordPressContainer $container): bool {
        try {
            $page = $container->pages()->resolve();
            $box1 = $container->box1();
            $box1?->apply($page, $container->schema(), $container->document());
            $container->box2()?->apply($page, $container->document(), $container->delivery()->head(), $container->text());

            return $box1 !== null && $page->indexable && (string) ($container->settings()->settings()['enable_schema'] ?? '') === '1';
        } catch (\Throwable $fault) {
            $container->recordFault('template_include', $fault);

            return false;
        }
    },
    seal: static function (WordPressContainer $container, string $page): void {
        try {
            $container->box1()?->seal($container->schema(), $container->delivery()->head(), $container->text(), new PageWords($page), $page);
        } catch (\Throwable $fault) {
            $container->recordFault('template_include', $fault);
        }
    },
);
