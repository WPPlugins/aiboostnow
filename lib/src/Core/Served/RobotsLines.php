<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class RobotsLines
{
    public const COMMENT   = 'comment';
    public const DIRECTIVE = 'directive';
    public const BLANK     = 'blank';

    public const FIELDS = ['User-agent', 'Disallow', 'Sitemap', 'Content-Signal'];

    /** @var list<array{0:string,1:TextValue|DataValue|null,2:DataValue|null}> kind, text, directive value */
    private array $lines = [];

    public function blank(): void
    {
        if ($this->lines === []) {
            return;
        }
        if (($this->lines[array_key_last($this->lines)][0] ?? '') === self::BLANK) {
            return;
        }

        $this->lines[] = [self::BLANK, null, null];
    }

    public function comment(?TextValue $text): void
    {
        if ($text === null) {
            return;
        }

        $this->lines[] = [self::COMMENT, $text, null];
    }

    public function crawlerComment(Crawler $crawler): void
    {
        $this->lines[] = [
            self::COMMENT,
            TextValue::ofKey($crawler->descriptionKey),
            DataValue::of(
                $crawler->userAgent . ' (' . $crawler->vendor . ')',
                'a crawler product token and the name of who runs it - proper nouns, never translated'
            ),
        ];
    }

    /**
     * @throws \DomainException for any field this class does not write. It throws
     */
    public function directive(string $field, DataValue $value): void
    {
        if (!\in_array($field, self::FIELDS, true)) {
            throw new \DomainException(
                'RobotsLines will not write a "' . $field . '" directive. It writes only: '
                . implode(', ', self::FIELDS) . '. An Allow: of ours merges into the owner\'s own '
                . 'group and can override a Disallow: they wrote themselves, so the managed block '
                . 'never loosens anything.'
            );
        }

        $this->lines[] = [self::DIRECTIVE, null, DataValue::of(
            $field . ': ' . $value->value(),
            $value->why()
        )];
    }

    public function hasDirective(): bool
    {
        foreach ($this->lines as [$kind]) {
            if ($kind === self::DIRECTIVE) {
                return true;
            }
        }

        return false;
    }

    public function isEmpty(): bool
    {
        foreach ($this->lines as [$kind]) {
            if ($kind !== self::BLANK) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{0:string,1:TextValue|DataValue}>
     */
    public function values(): array
    {
        $out = [];
        foreach ($this->lines as [$kind, $text, $directive]) {
            if ($text instanceof TextValue) {
                $out[] = [$kind, $text];
            }
            if ($directive instanceof DataValue) {
                $out[] = [$kind, $directive];
            }
        }

        return $out;
    }

    /** @return list<string> */
    public function languageKeys(): array
    {
        $keys = [];
        foreach ($this->values() as [, $value]) {
            if ($value instanceof TextValue) {
                $keys[] = $value->key();
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return list<array{0:string,1:string}>
     */
    public function humanValues(TextProviderPort $provider): array
    {
        $out = [];
        foreach ($this->lines as [$kind, $text]) {
            if ($text instanceof TextValue) {
                $out[] = ['ini:' . $text->key(), $text->render($provider)];
            }
        }

        return $out;
    }

    public function render(TextProviderPort $provider): string
    {
        $out = [ManagedBlock::begin()];

        foreach ($this->lines as [$kind, $text, $directive]) {
            if ($kind === self::BLANK) {
                $out[] = '';
                continue;
            }

            if ($kind === self::DIRECTIVE && $directive instanceof DataValue) {
                $out[] = self::flatten($directive->value());
                continue;
            }

            $words = $text instanceof TextValue ? self::flatten($text->render($provider)) : '';
            if ($words === '') {
                continue;
            }

            $out[] = $directive instanceof DataValue
                ? '# ' . self::flatten($directive->value()) . ' - ' . $words
                : '# ' . $words;
        }

        $out[] = ManagedBlock::end();

        return implode("\n", $out) . "\n";
    }

    private static function flatten(string $value): string
    {
        $value = str_replace(["\u{2028}", "\u{2029}"], ' ', $value);

        return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value) ?? $value);
    }
}
