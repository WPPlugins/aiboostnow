<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Box0\RobotsMetaDirectives;
use AiBoost\V1\Core\Cms\DocumentPort;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerValue;

defined('ABSPATH') or die;

final class WordPressDocument implements DocumentPort
{
    private const INDEX_AND_FOLLOW = ['index', 'noindex', 'follow', 'nofollow', 'none', 'all'];

    private bool $armed = false;

    private ?string $title = null;

    private ?string $wordpressTitleOnly = null;

    /** @var array<string,string> */
    private array $meta = [];

    private ?string $canonical = null;

    private ?string $own = null;

    public function __construct(private readonly WordPressRequest $request)
    {
    }

    public function arm(): void
    {
        $this->armed = true;
    }

    public function isHtml(): bool
    {
        return !(is_feed() || is_robots() || is_trackback() || is_embed() || is_favicon() || is_404());
    }

    public function title(): string
    {
        return $this->title ?? self::text(wp_get_document_title());
    }

    public function pageTitleOnly(): string
    {
        $full  = $this->title();
        $front = get_queried_object();
        if (is_front_page() && $front instanceof \WP_Post) {
            return self::text($front->post_title);
        }

        return $this->wordpressTitleOnly !== null && $this->wordpressTitleOnly !== '' ? $this->wordpressTitleOnly : $full;
    }

    public function setTitle(OwnerValue $title): void
    {
        $this->title = $title->value();
    }

    public function metaData(string $metaName): string
    {
        return $this->meta[$metaName] ?? match ($metaName) {
            'description' => WordPressPageDescription::ofThePage($this->request->pageOfTheList()),
            'robots'      => $this->own() !== '' ? $this->own() : self::spoken(apply_filters('wp_robots', [])),
            default       => '',
        };
    }

    public function setMetaData(string $metaName, OwnerValue|DataValue $value): void
    {
        $this->meta[$metaName] = $value->value();
    }

    public function addCanonicalLink(DataValue $url): void
    {
        $this->canonical = $url->value();
    }

    public function addAlternateLink(DataValue $language, DataValue $address): void
    {
    }

    public function otherLanguageLinks(): int
    {
        return 0;
    }

    public function dropOtherLanguageLinks(): void
    {
    }

    public function siteName(): string
    {
        return self::text((string) get_bloginfo('name'));
    }

    /**
     * @phpstan-param array<string,string> $parts
     * @phpstan-return array<string,string>
     */
    public function noteTitleParts(array $parts): array
    {
        if ($this->title === null) {
            $this->wordpressTitleOnly = self::text((string) ($parts['title'] ?? ''));
        }

        return $parts;
    }

    public function documentTitle(string $title): string
    {
        return $this->title === null ? $title : esc_html($this->title);
    }

    /**
     * @phpstan-param array<string,bool|string> $robots
     * @phpstan-return array<string,bool|string>
     */
    public function robots(array $robots): array
    {
        $decided = $this->meta['robots'] ?? ($this->armed && $this->own() !== '' ? $this->own() : null);
        if ($decided === null) {
            return $robots;
        }

        foreach (self::INDEX_AND_FOLLOW as $directive) {
            unset($robots[$directive]);
        }
        foreach (RobotsMetaDirectives::parse($decided) as $directive) {
            [$name, $value]  = array_pad(explode(':', $directive, 2), 2, null);
            $robots[$name] = $value ?? true;
        }

        return $robots;
    }

    public function canonicalUrl(string|false $url): string|false
    {
        return $this->canonical ?? $url;
    }

    public function printHead(): void
    {
        foreach ($this->meta as $name => $content) {
            if ($name !== 'robots') {
                echo '<meta name="' . esc_attr($name) . '" content="' . esc_attr($content) . '" />' . "\n";
            }
        }
        if ($this->canonical !== null && !is_singular()) {
            echo '<link rel="canonical" href="' . esc_url($this->canonical) . '" />' . "\n";
        }
    }

    private function own(): string
    {
        if ($this->own !== null) {
            return $this->own;
        }
        $facts = $this->request->pageFacts();

        return $this->own = $this->request->ownRobots($facts->entityKind, $facts->entityId);
    }

    /** @phpstan-param array<string,bool|string> $robots */
    private static function spoken(array $robots): string
    {
        $said = [];
        foreach ($robots as $name => $value) {
            if ($value === true) {
                $said[] = $name;
            } elseif (\is_string($value) && $value !== '') {
                $said[] = $name . ':' . $value;
            }
        }

        return implode(', ', $said);
    }

    private static function text(string $html): string
    {
        return html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
