<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Output\BodyBlock;
use AiBoost\V1\Core\Output\HeadBlock;
use AiBoost\V1\Core\Output\OutputFinalizer;
use AiBoost\V1\Core\Output\PageBlocksSlot;

defined('ABSPATH') or die;

final class WordPressPageDelivery
{
    public const NONE = 'none';

    public const WORDPRESS_BUFFER = 'wordpress-buffer';

    public const HOOKS = 'hooks';

    public const WORDPRESS_BUFFER_FROM = '6.9-alpha';

    public const SHOULD_BUFFER = 'wp_should_output_buffer_template_for_enhancement';

    public const BUFFER_FILTER = 'wp_template_enhancement_output_buffer';

    public const BUFFER_STARTED = 'wp_template_enhancement_output_buffer_started';

    public const OWNERS_CODE = 'aiboost_print_owners_code';

    public const OWNERS_CODE_KEPT = 'aiboost_owners_code_kept';

    private const SCRIPTS = '#(<script\b[^>]*>.*?</script\s*>)#is';

    private const ONE_SCRIPT = '#^<script\b([^>]*)>(.*)</script\s*>$#is';

    private const ATTRIBUTE = '#([^\s=/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+)))?#';

    private const WRITTEN = [
        'meta'     => ['name' => true, 'property' => true, 'content' => true, 'data-*' => true],
        'link'     => ['rel' => true, 'type' => true, 'href' => true, 'data-*' => true],
        'noscript' => ['data-*' => true],
        'iframe'   => ['src' => true, 'height' => true, 'width' => true, 'style' => true, 'data-*' => true],
    ];

    private ?HeadBlock $head = null;

    private ?BodyBlock $body = null;

    private string $delivery = self::NONE;

    private bool $chosen = false;

    private bool $wordPressBufferStarted = false;

    private bool $sealed = false;

    public function __construct(private readonly WordPressContainer $container)
    {
    }

    public function head(): HeadBlock
    {
        return $this->head ??= new HeadBlock(null, $this->hideComments());
    }

    public function body(): BodyBlock
    {
        return $this->body ??= new BodyBlock(null, $this->hideComments());
    }

    public function delivery(): string
    {
        return $this->delivery;
    }

    public function wire(): void
    {
        add_filter('template_include', [$this, 'choose'], PHP_INT_MAX);
    }

    public function choose(mixed $template): mixed
    {
        if ($this->chosen) {
            return $template;
        }
        $this->chosen = true;
        if (!$this->fill()) {
            return $template;
        }

        add_action('wp_head', [$this, 'printHead'], 99);
        add_action('wp_body_open', [$this, 'printBodyStart'], 1);
        add_action('wp_footer', [$this, 'printBodyEnd'], 999);

        $this->delivery = self::HOOKS;
        if (self::wordPressBuffers() && (bool) apply_filters(self::SHOULD_BUFFER, true)) {
            add_action(self::BUFFER_STARTED, [$this, 'noteWordPressBufferStarted']);
            add_filter(self::BUFFER_FILTER, [$this, 'sealPage']);
            $this->delivery = self::WORDPRESS_BUFFER;
        }

        return $template;
    }

    public function noteWordPressBufferStarted(): void
    {
        $this->wordPressBufferStarted = true;
    }

    public function sealPage(mixed $page): mixed
    {
        if ($this->sealed || !\is_string($page)) {
            return $page;
        }
        $this->sealed = true;

        $this->sealOrgans($page);
        $finalizer   = new OutputFinalizer($this->head(), $this->body(), $this->container->text(), self::written(...));
        $application = $this->container->application();
        $application->setBody($page);
        $finalizer->finalize($application);

        return $application->getBody();
    }

    public function printHead(): void
    {
        if ($this->delivery === self::WORDPRESS_BUFFER && !$this->wordPressBufferStarted) {
            $this->delivery = self::HOOKS;
        }
        if ($this->delivery !== self::HOOKS || $this->sealed) {
            return;
        }
        $this->sealed = true;

        $this->sealOrgans(self::postContent());
        $parts = $this->head()->renderParts($this->container->text());
        if ($parts !== []) {
            self::deliver($parts);
            echo "\n";
        }
    }

    public function printBodyStart(): void
    {
        if ($this->delivery !== self::HOOKS) {
            return;
        }
        $parts = $this->body()->renderBodyParts($this->container->text());
        if ($parts !== []) {
            echo "\n";
            self::deliver($parts);
        }
    }

    public function printBodyEnd(): void
    {
        if ($this->delivery !== self::HOOKS) {
            return;
        }
        $parts = $this->body()->renderFooterParts($this->container->text());
        if ($parts !== []) {
            self::deliver($parts);
            echo "\n";
        }
    }

    /** @phpstan-param list<array{0:string,1:bool}> $parts */
    private static function deliver(array $parts): void
    {
        foreach ($parts as [$markup, $owners]) {
            if ($owners) {
                do_action(self::OWNERS_CODE, $markup);
                continue;
            }
            foreach (preg_split(self::SCRIPTS, $markup, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
                self::printWritten($piece);
            }
        }
    }

    /** @phpstan-param list<array{0:string,1:bool}> $parts */
    private static function written(array $parts): string
    {
        $out = '';
        foreach ($parts as [$markup, $owners]) {
            if ($owners) {
                $kept = apply_filters(self::OWNERS_CODE_KEPT, '', $markup);
                $out .= \is_string($kept) ? $kept : '';
                continue;
            }
            foreach (preg_split(self::SCRIPTS, $markup, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
                $out .= self::writtenPiece($piece);
            }
        }

        return $out;
    }

    private static function writtenPiece(string $piece): string
    {
        if (preg_match(self::ONE_SCRIPT, $piece, $script) !== 1) {
            add_filter('safe_style_css', [self::class, 'hiddenStyles']);
            $kept = wp_kses($piece, self::WRITTEN);
            remove_filter('safe_style_css', [self::class, 'hiddenStyles']);

            return $kept;
        }
        $attributes = self::attributes($script[1]);
        if (trim($script[2]) === '' && isset($attributes['src'])) {
            return wp_get_script_tag($attributes);
        }

        return wp_get_inline_script_tag($script[2], $attributes);
    }

    private static function printWritten(string $piece): void
    {
        if (preg_match(self::ONE_SCRIPT, $piece, $script) !== 1) {
            add_filter('safe_style_css', [self::class, 'hiddenStyles']);
            echo wp_kses($piece, self::WRITTEN);
            remove_filter('safe_style_css', [self::class, 'hiddenStyles']);

            return;
        }
        $attributes = self::attributes($script[1]);
        if (trim($script[2]) === '' && isset($attributes['src'])) {
            wp_print_script_tag($attributes);

            return;
        }
        wp_print_inline_script_tag($script[2], $attributes);
    }

    /** @phpstan-return list<string> */
    public static function hiddenStyles(mixed $styles): array
    {
        return array_values(array_unique(array_merge(\is_array($styles) ? array_map('strval', $styles) : [], ['display', 'visibility'])));
    }

    /** @phpstan-return array<string,string|true> */
    private static function attributes(string $tag): array
    {
        preg_match_all(self::ATTRIBUTE, $tag, $found, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $attributes = [];
        foreach ($found as $attribute) {
            $value = $attribute[2] ?? $attribute[3] ?? $attribute[4] ?? null;
            $attributes[strtolower((string) $attribute[1])] = $value === null ? true : html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $attributes;
    }

    private function fill(): bool
    {
        if (!$this->container->application()->isSite() || !$this->container->document()->isHtml() || $this->container->isPreview()) {
            return false;
        }
        $settings = $this->container->liveSettings();
        if ($settings === null) {
            return false;
        }

        $sealAdds = false;
        foreach ($this->container->organs() as $organ) {
            if ($organ->fill !== null && ($organ->fill)($this->container)) {
                $sealAdds = true;
            }
        }
        (new PageBlocksSlot($this->container->extensions()))->appendPageBlocks($this->head(), $this->body(), $settings);

        return $sealAdds || $this->head()->hasContent() || $this->body()->hasContent();
    }

    private function sealOrgans(string $page): void
    {
        foreach ($this->container->organs() as $organ) {
            if ($organ->seal !== null) {
                ($organ->seal)($this->container, $page);
            }
        }
    }

    private function hideComments(): bool
    {
        $read = $this->container->settings();

        return !$read->isUnreadable() && (string) ($read->settings()['hide_comments'] ?? '') === '1';
    }

    private static function wordPressBuffers(): bool
    {
        return version_compare((string) ($GLOBALS['wp_version'] ?? '0'), self::WORDPRESS_BUFFER_FROM, '>=');
    }

    private static function postContent(): string
    {
        if (!is_singular()) {
            return '';
        }

        return (string) apply_filters('the_content', (string) get_post_field('post_content', get_queried_object_id()));
    }
}
