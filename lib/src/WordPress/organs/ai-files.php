<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

use AiBoost\V1\Core\Ai\AiRequest;
use AiBoost\V1\Core\Output\Section;
use AiBoost\V1\WordPress\Organ;
use AiBoost\V1\WordPress\WordPressAiFiles;
use AiBoost\V1\WordPress\WordPressContainer;
use AiBoost\V1\WordPress\WordPressServedFileResponder;

defined('ABSPATH') or die;

return new Organ(
    name: 'ai files',
    hooks: static function (WordPressContainer $container): void {
        add_filter('do_parse_request', static function (mixed $parse) use ($container): mixed {
            try {
                (new WordPressAiFiles($container))->answer($container->request()->path(), WordPressServedFileResponder::forRequest());
            } catch (\Throwable $fault) {
                $container->recordFault('do_parse_request', $fault);
            }

            return $parse;
        }, 5);
    },
    fill: static function (WordPressContainer $container): bool {
        try {
            $ai = (new WordPressAiFiles($container))->ai();
            if ($ai === null || $ai->copyAsked(AiRequest::fromPath($container->request()->path())) !== null) {
                return false;
            }
            $link = $ai->discoveryLink($container->pages()->resolve());
            if ($link !== null) {
                $container->delivery()->head()->pushSection(Section::AEO, $link, 'box3');
            }
        } catch (\Throwable $fault) {
            $container->recordFault('template_include', $fault);
        }

        return false;
    },
);
