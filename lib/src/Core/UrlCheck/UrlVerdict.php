<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

final class UrlVerdict
{
    public const OK = 'ok';

    public const REDIRECT = 'redirect';

    public const BROKEN = 'broken';

    public const UNREACHABLE = 'unreachable';

    public const REFUSED = 'refused';

    public const CANON_OK       = 'ok';
    public const CANON_MISSING  = 'missing';
    public const CANON_MANY     = 'many';
    public const CANON_ELSEWHERE = 'elsewhere';
    public const CANON_OFFSITE  = 'offsite';

    public const CANON_UNKNOWN  = 'unknown';

    /**
     * @param string                                                          $url      the address asked about
     * @param string                                                          $finalUrl the address that answered last
     * @param list<array{url:string,http:?int,nextUrl:string,refused:bool}>   $chain    one entry per hop requested
     * @param string                                                          $reason   the fetch reason code, '' on success
     * @param list<string>                                                    $labels   what is behind this address, ids only
     */
    public function __construct(
        public readonly string $url,
        public readonly string $finalUrl,
        public readonly ?int $http,
        public readonly string $category,
        public readonly array $chain,
        public readonly string $canonical,
        public readonly string $canonicalStatus,
        public readonly bool $noindex,
        public readonly string $noindexFrom,
        public readonly bool $thin,
        public readonly int $textChars,
        public readonly string $reason,
        public readonly string $kind = '',
        public readonly string $title = ''
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'url'             => $this->url,
            'finalUrl'        => $this->finalUrl,
            'http'            => $this->http,
            'category'        => $this->category,
            'chain'           => $this->chain,
            'hops'            => max(0, \count($this->chain) - 1),
            'canonical'       => $this->canonical,
            'canonicalStatus' => $this->canonicalStatus,
            'noindex'         => $this->noindex,
            'noindexFrom'     => $this->noindexFrom,
            'thin'            => $this->thin,
            'thinIsHint'      => true,
            'textChars'       => $this->textChars,
            'reason'          => $this->reason,
            'kind'            => $this->kind,
            'title'           => $this->title,
        ];
    }

    /**
     * @param array<string,mixed> $row
     */
    public static function fromArray(array $row): self
    {
        $chain = [];
        foreach (\is_array($row['chain'] ?? null) ? $row['chain'] : [] as $hop) {
            if (!\is_array($hop)) {
                continue;
            }
            $chain[] = [
                'url'     => (string) ($hop['url'] ?? ''),
                'http'    => isset($hop['http']) && $hop['http'] !== null ? (int) $hop['http'] : null,
                'nextUrl' => (string) ($hop['nextUrl'] ?? ''),
                'refused' => (bool) ($hop['refused'] ?? false),
            ];
        }

        return new self(
            (string) ($row['url'] ?? ''),
            (string) ($row['finalUrl'] ?? ''),
            isset($row['http']) && $row['http'] !== null ? (int) $row['http'] : null,
            \in_array($row['category'] ?? '', self::CATEGORIES, true) ? (string) $row['category'] : self::UNREACHABLE,
            $chain,
            (string) ($row['canonical'] ?? ''),
            (string) ($row['canonicalStatus'] ?? self::CANON_UNKNOWN),
            (bool) ($row['noindex'] ?? false),
            (string) ($row['noindexFrom'] ?? ''),
            (bool) ($row['thin'] ?? false),
            (int) ($row['textChars'] ?? 0),
            (string) ($row['reason'] ?? ''),
            (string) ($row['kind'] ?? ''),
            (string) ($row['title'] ?? '')
        );
    }

    /** @var list<string> */
    public const CATEGORIES = [self::OK, self::REDIRECT, self::BROKEN, self::UNREACHABLE, self::REFUSED];
}
