<?php

/**
 * @package     AiBoost\V1\Core\Language
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Language;

defined('ABSPATH') or die;

final class LanguageCodes
{
    /** @var array<string,array{tag:string,sef:string}> */
    private array $languages = [];

    /** @var array<string,string> */
    private array $ownerCodes = [];

    /**
     * @phpstan-param array<string,string> $sefByTag
     * @phpstan-param array<string,string> $ownerCodes
     */
    public static function of(array $sefByTag = [], array $ownerCodes = []): self
    {
        $codes = new self();

        foreach ($ownerCodes as $code => $owner) {
            $owner = trim((string) $owner);
            if ($owner !== '') {
                $codes->ownerCodes[LanguageCodeTable::key((string) $code)] = $owner;
            }
        }

        foreach ($sefByTag as $tag => $sef) {
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $codes->languages[LanguageCodeTable::key($tag)] = ['tag' => $tag, 'sef' => trim((string) $sef)];
            }
        }

        return $codes;
    }

    public function tagOf(string $language): string
    {
        return $this->languages[LanguageCodeTable::key($language)]['tag'] ?? '';
    }

    public function sefOf(string $language): string
    {
        return $this->languages[LanguageCodeTable::key($language)]['sef'] ?? '';
    }

    /** @phpstan-return array<string,string> */
    public function sefByTag(): array
    {
        $out = [];
        foreach ($this->languages as $language) {
            $out[$language['tag']] = $language['sef'];
        }

        return $out;
    }

    public function codeFor(string $tag): string
    {
        $code  = $this->tableCode($tag);
        $owner = $this->ownerCodeFor($tag, $code);

        return $owner === null ? $code : LanguageCodeTable::canonicalCode($owner);
    }

    public function documentCode(string $tag): string
    {
        $tag = trim($tag);
        if ($tag === '' || $tag === '*') {
            return '';
        }

        $code = $this->codeFor($tag);
        if ($code !== '') {
            return $code;
        }

        $table = $this->tableCode($tag);

        return $table !== '' ? $table : $tag;
    }

    /** @phpstan-return array<string,string> */
    public function refusedOwnerCodes(): array
    {
        $out = [];
        foreach ($this->languages as $language) {
            $owner = $this->ownerCodeFor($language['tag'], $this->tableCode($language['tag']));
            if ($owner !== null && LanguageCodeTable::canonicalCode($owner) === '') {
                $out[$language['tag']] = $owner;
            }
        }

        return $out;
    }

    /** @phpstan-return list<string> */
    public function unpublishable(): array
    {
        $out = [];
        foreach ($this->languages as $language) {
            $code = $this->tableCode($language['tag']);
            if ($code === '' && $this->ownerCodeFor($language['tag'], $code) === null) {
                $out[] = $language['tag'];
            }
        }

        return $out;
    }

    private function tableCode(string $tag): string
    {
        return LanguageCodeTable::of($tag, $this->sefOf($tag));
    }

    private function ownerCodeFor(string $tag, string $code): ?string
    {
        return ($code === '' ? null : $this->ownerCodes[LanguageCodeTable::key($code)] ?? null) ?? $this->ownerCodes[LanguageCodeTable::key($tag)] ?? null;
    }
}
