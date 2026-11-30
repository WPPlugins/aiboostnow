<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

defined('ABSPATH') or die;

final class ConfigPlan
{
    public const REFUSED_FILE = 'file';

    public const REFUSED_LARGE = 'large';

    public const REFUSED_NOT_JSON = 'notjson';

    public const REFUSED_FOREIGN = 'foreign';

    public const REFUSED_NOTHING = 'nothing';

    public const REFUSED_NEWER = 'newer';

    /**
     * @param string                $refusal     one of the REFUSED_* codes, or '' when the file was read
     * @param array<string,string>  $settings    the values this version can use, manifest keys only
     * @param list<string>          $unknownKeys keys the file carried that this version does not declare
     * @param array<string,string>  $meta        what the file says about where it came from
     */
    private function __construct(
        public readonly string $refusal,
        public readonly array $settings,
        public readonly array $unknownKeys,
        public readonly array $meta,
        public readonly array $groups = [],
        public readonly array $sections = [],
        public readonly array $retiredKeys = [],
        public readonly array $picks = [],
        public readonly ?array $otherCms = null
    ) {
    }

    public static function refused(string $reason): self
    {
        return new self($reason, [], [], []);
    }

    /**
     * @param array<string,string> $settings
     * @param list<string>         $unknownKeys
     * @param array<string,string> $meta
     */
    public static function accepted(array $settings, array $unknownKeys, array $meta, array $groups = [], array $sections = [], array $retiredKeys = [], array $picks = []): self
    {
        return new self('', $settings, $unknownKeys, $meta, $groups, $sections, $retiredKeys, $picks);
    }

    /**
     * @phpstan-param array<string,string> $settings
     * @phpstan-param list<string> $unknownKeys
     * @phpstan-param list<array{key:string,reason:string,item:string,count:int}> $leftOut every item left out, with its reason
     * @phpstan-param array{cms:string,cmsName:string} $from the CMS the file came from, and what an owner calls it
     */
    public function fromTheOtherCms(array $settings, array $unknownKeys, array $groups, array $sections, array $leftOut, array $from): self
    {
        return new self('', $settings, $unknownKeys, $from + $this->meta, $groups, $sections, $this->retiredKeys, $this->picks, $leftOut);
    }

    /** @phpstan-return list<array{key:string,version:string}> each retired key with the version that retired it */
    public function retiredRows(): array
    {
        $rows = [];
        foreach ($this->retiredKeys as $key => $version) {
            $rows[] = ['key' => (string) $key, 'version' => (string) $version];
        }

        return $rows;
    }

    public function isRefused(): bool
    {
        return $this->refusal !== '';
    }
}
