<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Box0\NativeSlots;
use AiBoost\V1\Core\Page\PageContext;

defined('ABSPATH') or die;

final class AiSettings
{
    public const SIGNALS = [
        'search'   => 'content_signal_search',
        'ai-input' => 'content_signal_ai_input',
        'ai-train' => 'content_signal_ai_train',
    ];

    public const SIGNAL_UNSET = 'unset';

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<\AiBoost\V1\Core\Box0\AdvancedSeoPort> $advancedSeo
     */
    public function __construct(private readonly array $settings, private readonly array $advancedSeo = [])
    {
    }

    public function canonicalWrittenFor(PageContext $page): string
    {
        return NativeSlots::canonicalWritten($this->settings, $page, $this->advancedSeo);
    }

    public function llmsIsEnabled(): bool
    {
        return $this->raw('enable_llms') === '1';
    }

    public function hidesComments(): bool
    {
        return $this->raw('hide_comments') === '1';
    }

    public function followsSitemap(): bool
    {
        return $this->raw('llms_follow_sitemap') !== '0';
    }

    public function includesBusinessDetails(): bool
    {
        return $this->raw('llms_include_about') === '1';
    }

    public function recentArticleCount(): int
    {
        $raw = trim($this->raw('llms_recent_articles'));
        if ($raw === '0') {
            return 0;
        }

        $value = (int) $raw;

        return $value > 0 ? $value : 10;
    }

    public function contentSignalsAreEnabled(): bool
    {
        return $this->raw('enable_content_signals') === '1';
    }

    /**
     * @return array<string,string>
     */
    public function statedSignals(): array
    {
        if (!$this->contentSignalsAreEnabled()) {
            return [];
        }

        $out = [];
        foreach (self::SIGNALS as $wire => $key) {
            $value = strtolower(trim($this->raw($key)));
            if ($value === 'yes' || $value === 'no') {
                $out[$wire] = $value;
            }
        }

        return $out;
    }

    public function indexNowIsEnabled(): bool
    {
        return $this->raw('enable_indexnow') === '1' && $this->indexNowKey() !== '';
    }

    public function servedIndexNowKey(): string
    {
        return $this->indexNowIsEnabled() ? $this->indexNowKey() : '';
    }

    public function indexNowKey(): string
    {
        $key = trim($this->raw('indexnow_key'));

        return preg_match('/^[A-Za-z0-9\-]{8,128}$/', $key) === 1 ? $key : '';
    }

    public function indexNowAutoSubmits(): bool
    {
        return $this->indexNowIsEnabled() && $this->raw('indexnow_auto_submit') === '1';
    }

    public function businessType(): string
    {
        return $this->raw('schema_type');
    }

    private function raw(string $key): string
    {
        $value = $this->settings[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
