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
    name: 'head',
    hooks: static function (WordPressContainer $container): void {
        $document = $container->document();
        add_filter('document_title_parts', [$document, 'noteTitleParts'], PHP_INT_MAX);
        add_filter('pre_get_document_title', [$document, 'documentTitle'], PHP_INT_MAX);
        add_filter('wp_robots', [$document, 'robots'], PHP_INT_MAX);
        add_filter('get_canonical_url', [$document, 'canonicalUrl'], PHP_INT_MAX);
        add_action('wp_head', [$document, 'printHead'], 1);
        add_action('template_redirect', static function () use ($container, $document): void {
            try {
                $box0 = $container->box0();
                if ($box0 === null || $container->isPreview()) {
                    return;
                }
                $document->arm();
                $box0->apply($container->pages()->resolve(), $document, $container->delivery()->head());
            } catch (\Throwable $fault) {
                $container->recordFault('template_redirect', $fault);
            }
        }, PHP_INT_MAX);
    },
);
