<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

defined('ABSPATH') or die;

final class LlmsEntry
{
    /**
     * @param string                $title      the page's own title, already plain text
     * @param string                $url        an absolute URL the site really serves
     * @param string                $note       a one-line description, or ''
     * @param string                $kind       the sitemap kind this came from
     * @param list<LlmsAlternate>   $alternates per-language siblings — always [] in v1
     */
    public function __construct(
        public readonly string $title,
        public readonly string $url,
        public readonly string $note = '',
        public readonly string $kind = '',
        public readonly array $alternates = [],
        public readonly string $lastmod = '',
        public readonly string $item = ''
    ) {
    }

    /**
     * @param list<LlmsAlternate> $alternates
     */
    public function withAlternates(array $alternates): self
    {
        $kept = [];
        foreach ($alternates as $alternate) {
            if ($alternate instanceof LlmsAlternate) {
                $kept[] = $alternate;
            }
        }

        if ($kept === []) {
            return $this;
        }

        return new self(
            title:      $this->title,
            url:        $this->url,
            note:       $this->note,
            kind:       $this->kind,
            alternates: [...$this->alternates, ...$kept],
            lastmod:    $this->lastmod,
            item:       $this->item,
        );
    }

    public function toLine(): string
    {
        $title = self::flatten($this->title);
        $title = str_replace(['[', ']', '(', ')'], ['\\[', '\\]', '\\(', '\\)'], $title);
        if ($title === '') {
            $title = $this->url;
        }

        $line = '- [' . $title . '](' . $this->url . ')';

        $note = str_replace(['[', ']', '(', ')'], ['\\[', '\\]', '\\(', '\\)'], self::flatten($this->note));
        if ($note !== '') {
            $line .= ': ' . $note;
        }

        foreach ($this->alternates as $alternate) {
            $line .= ' ' . $alternate->toSuffix();
        }

        return $line;
    }

    private static function flatten(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', trim($value));

        if (preg_match('//u', $value) !== 1) {
            $repaired = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            $value    = $repaired === false ? preg_replace('/[\x80-\xFF]/', '', $value) ?? '' : $repaired;
        }

        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/ {2,}/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
