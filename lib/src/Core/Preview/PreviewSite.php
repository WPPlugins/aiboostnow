<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

use AiBoost\V1\Core\Page\SiteShapePort;
use AiBoost\V1\Core\Served\RobotsPublisher;
use AiBoost\V1\Core\Served\SiteFilesPort;
use AiBoost\V1\Core\Served\SiteReach;

defined('ABSPATH') or die;

final class PreviewSite
{
    /** @phpstan-var array<string,mixed>|null */
    private ?array $settings = null;

    /**
     * @phpstan-param \Closure():array<string,mixed> $readSettings the settings as the site publishes them, [] when unreadable
     * @phpstan-param \Closure(array<string,mixed>):SiteReach $reach
     * @phpstan-param \Closure(array<string,mixed>):RobotsPublisher $publisher
     * @phpstan-param \Closure():list<string> $pages the addresses of the pages the site lists, read when its sitemap names none
     * @phpstan-param (\Closure(string):string)|null $editorOf the address of the editor of the post an address shows, '' for none; null where the CMS names no editor
     */
    public function __construct(
        public readonly string $root,
        public readonly SiteFilesPort $files,
        public readonly SiteShapePort $shape,
        private readonly \Closure $readSettings,
        private readonly \Closure $reach,
        private readonly \Closure $publisher,
        private readonly \Closure $pages,
        private readonly ?\Closure $editorOf = null
    ) {
    }

    /** @phpstan-return array<string,mixed> */
    public function settings(): array
    {
        return $this->settings ??= ($this->readSettings)();
    }

    public function reach(): SiteReach
    {
        return ($this->reach)($this->settings());
    }

    public function publisher(): RobotsPublisher
    {
        return ($this->publisher)($this->settings());
    }

    /** @phpstan-return list<string> */
    public function pages(): array
    {
        return ($this->pages)();
    }

    /** @phpstan-return array{editUrl?:string} */
    public function editorOf(string $url): array
    {
        if ($this->editorOf === null) {
            return [];
        }

        return ['editUrl' => $url === '' ? '' : ($this->editorOf)($url)];
    }
}
