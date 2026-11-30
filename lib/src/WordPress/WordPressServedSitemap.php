<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Box0\AdvancedSeoPort;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\SiteShapePort;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Sitemap\SitemapRequest;
use AiBoost\V1\Core\Sitemap\SitemapSettings;
use AiBoost\V1\Core\Sitemap\TranslatedSitemapSource;

defined('ABSPATH') or die;

final class WordPressServedSitemap
{
    public const PLACE = 'do_parse_request';

    private const WORDPRESS_SITEMAP = 'wp-sitemap.xml';

    private bool $tookWordPresss = false;

    public function __construct(
        private readonly WordPressContainer $container,
        private readonly WordPressSitemapResponder $responder
    ) {
    }

    /** @phpstan-param array<string,mixed> $settings what the site publishes */
    public static function build(WordPressSitemapSource $source, array $settings, ExtensionSlots $extensions, SiteShapePort $shape): Sitemap
    {
        $advancedSeo = array_values($extensions->ports(AdvancedSeoPort::class));

        return new Sitemap(
            new SitemapSettings($settings, $advancedSeo),
            new TranslatedSitemapSource($source, $extensions->contentRow()),
            IndexabilityPolicy::fromSettings($settings, $advancedSeo)->withSiteShape($shape->basePath(), $shape->sefLanguagePrefixes(), $shape->sefServedBare()),
            $extensions
        );
    }

    public function wordPressSitemaps(bool $enabled): bool
    {
        if ((string) get_option('permalink_structure', '') === '') {
            return $enabled;
        }
        try {
            if (!$this->serves()) {
                return $enabled;
            }
        } catch (\Throwable $fault) {
            $this->record($fault);

            return $enabled;
        }
        $this->tookWordPresss = $enabled;

        return false;
    }

    public function answer(bool $parse): bool
    {
        try {
            $asked   = $this->container->request();
            $request = SitemapRequest::fromPath((string) wp_parse_url($asked->currentUrl(), PHP_URL_PATH), $asked->basePath());
            if ($request->kind === SitemapRequest::ASKED && $request->file === self::WORDPRESS_SITEMAP) {
                if ($this->tookWordPresss && $this->serves()) {
                    $this->responder->redirect(home_url('/' . SitemapRequest::FILE_MAIN));
                }

                return $parse;
            }
            if (!$request->isAnsweredIn($this->container->extensions())) {
                return $parse;
            }
            $document = $this->container->sitemap()?->document($request);
            if ($document !== null) {
                $this->responder->send($document);
            }
        } catch (\Throwable $fault) {
            $this->record($fault);
        }

        return $parse;
    }

    private function serves(): bool
    {
        return $this->container->sitemap()?->isEnabled() ?? false;
    }

    private function record(\Throwable $fault): void
    {
        $this->container->recordFault(self::PLACE, $fault);
    }
}
