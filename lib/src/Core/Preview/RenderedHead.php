<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

defined('ABSPATH') or die;

final class RenderedHead
{
    private const SOCIAL_PREFIXES = ['og:', 'twitter:', 'article:', 'fb:'];

    private string $title = '';
    private string $description = '';
    private string $canonical = '';
    private string $robots = '';

    /** @var array<string,string> every name/property → content meta on the page */
    private array $meta = [];

    /** @var array<string,string> */
    private array $metaNames = [];

    private bool $hasBlock = false;
    private bool $hasMarkedTags = false;

    public function __construct(string $html)
    {
        $this->parse($html);
    }

    public function title(): string
    {
        return $this->title;
    }

    public function metaDescription(): string
    {
        return $this->description;
    }

    public function canonical(): string
    {
        return $this->canonical;
    }

    public function robots(): string
    {
        return $this->robots;
    }

    /** @phpstan-param list<string> $bots @phpstan-return array<string,string> */
    public function botRobots(array $bots): array
    {
        $out = [];
        foreach ($bots as $bot) {
            if (isset($this->meta[$bot])) {
                $out[$this->metaNames[$bot]] = $this->meta[$bot];
            }
        }

        return $out;
    }

    public function isNoindex(): bool
    {
        return $this->robots !== '' && str_contains(strtolower($this->robots), 'noindex');
    }

    public function hasAiBoostBlock(): bool
    {
        return $this->hasBlock || $this->hasMarkedTags;
    }

    public function hasNamedBlock(): bool
    {
        return $this->hasBlock;
    }

    /**
     * @return array<string,string>
     */
    public function socialTags(): array
    {
        $out = [];
        foreach ($this->meta as $name => $content) {
            foreach (self::SOCIAL_PREFIXES as $prefix) {
                if (str_starts_with($name, $prefix)) {
                    $out[$name] = $content;
                    break;
                }
            }
        }

        return $out;
    }

    private function parse(string $html): void
    {
        $this->hasBlock = trim(OurOutput::blocks($html)) !== '';

        $this->hasMarkedTags = !$this->hasBlock && trim(OurOutput::markedTags($html)) !== '';

        if (preg_match('~<title[^>]*>(.*?)</title>~is', $html, $m) === 1) {
            $this->title = self::decode($m[1]);
        }

        if (preg_match_all('~<meta\b[^>]*>~is', $html, $tags) !== false) {
            foreach ($tags[0] as $tag) {
                $name = self::attr($tag, 'name') ?? self::attr($tag, 'property');
                if ($name === null || $name === '') {
                    continue;
                }
                $content = self::attr($tag, 'content');
                if ($content === null) {
                    continue;
                }
                $key = strtolower($name);
                if (!\array_key_exists($key, $this->meta)) {
                    $this->meta[$key]      = self::decode($content);
                    $this->metaNames[$key] = $name;
                }
            }
        }

        $this->description = $this->meta['description'] ?? '';
        $this->robots      = $this->meta['robots'] ?? '';

        if (preg_match_all('~<link\b[^>]*>~is', $html, $links) !== false) {
            foreach ($links[0] as $tag) {
                $rel = strtolower((string) (self::attr($tag, 'rel') ?? ''));
                if ($rel !== '' && str_contains($rel, 'canonical')) {
                    $href = self::attr($tag, 'href');
                    if ($href !== null && $href !== '') {
                        $this->canonical = self::decode($href);
                        break;
                    }
                }
            }
        }
    }

    private static function attr(string $tag, string $name): ?string
    {
        $q = preg_quote($name, '~');
        if (preg_match('~\b' . $q . '\s*=\s*"([^"]*)"~i', $tag, $m) === 1) {
            return $m[1];
        }
        if (preg_match('~\b' . $q . "\s*=\s*'([^']*)'~i", $tag, $m) === 1) {
            return $m[1];
        }
        if (preg_match('~\b' . $q . '\s*=\s*([^\s"\'>]+)~i', $tag, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    private static function decode(string $value): string
    {
        return trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
