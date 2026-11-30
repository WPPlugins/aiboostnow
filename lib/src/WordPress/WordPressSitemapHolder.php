<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Health\Artefacts;
use AiBoost\V1\Core\Served\SiteFilesPort;
use AiBoost\V1\Core\Sitemap\SitemapRequest;

defined('ABSPATH') or die;

final class WordPressSitemapHolder
{
    public const NOBODY = '';

    public const AIOSEO = 'all-in-one-seo-pack';

    public const FILE = 'file';

    private const SWITCH = 'enable_sitemap';

    private const AIOSEO_PLUGINS = ['all-in-one-seo-pack/all_in_one_seo_pack.php', 'all-in-one-seo-pack-pro/all_in_one_seo_pack.php'];

    private const AIOSEO_OPTIONS = 'aioseo_options';

    private ?string $holder = null;

    public function __construct(private readonly SiteFilesPort $files)
    {
    }

    public function holder(): string
    {
        if ($this->holder !== null) {
            return $this->holder;
        }
        if ($this->files->exists(SitemapRequest::FILE_MAIN)) {
            return $this->holder = self::FILE;
        }

        return $this->holder = $this->aioseoServesIt() ? self::AIOSEO : self::NOBODY;
    }

    /**
     * @phpstan-param array<string,mixed> $settings what the site publishes
     * @phpstan-return array<string,mixed> the same, with the sitemap off where another holds its address
     */
    public function published(array $settings): array
    {
        if (($settings[self::SWITCH] ?? '0') !== '1' || $this->holder() === self::NOBODY) {
            return $settings;
        }

        return [self::SWITCH => '0'] + $settings;
    }

    /**
     * @phpstan-param array<string,mixed> $settings what the site publishes, before a file is weighed
     * @phpstan-return array<string,mixed> the same, with the sitemap off where AIOSEO would hold its address once a file is set aside
     */
    public function publishedOnceTheFileIsAside(array $settings): array
    {
        if (($settings[self::SWITCH] ?? '0') !== '1' || !$this->aioseoServesIt()) {
            return $settings;
        }

        return [self::SWITCH => '0'] + $settings;
    }

    /** @phpstan-return array<string,string> artefact => the name key of the plugin whose own setting stands AI Boost's down */
    public function stoodDown(): array
    {
        return $this->aioseoServesIt() ? [Artefacts::SITEMAP => WordPressOtherWriters::nameKeyOf(self::AIOSEO)] : [];
    }

    private function aioseoServesIt(): bool
    {
        $active  = (array) get_option('active_plugins', []);
        $network = is_multisite() ? (array) get_site_option('active_sitewide_plugins', []) : [];
        $found   = false;
        foreach (self::AIOSEO_PLUGINS as $plugin) {
            $found = $found || \in_array($plugin, $active, true) || isset($network[$plugin]);
        }
        if (!$found) {
            return false;
        }

        $options = get_option(self::AIOSEO_OPTIONS, '');
        $options = \is_string($options) ? json_decode($options, true) : $options;
        $enable  = \is_array($options) ? ($options['sitemap']['general']['enable'] ?? true) : true;

        return $enable !== false && $enable !== 0 && $enable !== '0' && $enable !== '';
    }
}
