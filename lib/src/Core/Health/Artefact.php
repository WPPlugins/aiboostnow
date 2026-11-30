<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

final class Artefact
{
    public const SEEN = 'seen';

    public const ABSENT = 'absent';

    public const UNSEEN = 'unseen';

    private function __construct(
        public readonly string $state,
        public readonly string $url,
        public readonly ?int $http,
        private readonly string $body,
        public readonly string $reason,
        public readonly array $headers = []
    ) {
    }

    /**
     * @param string $url  the address that was finally fetched (after any hops)
     * @param int    $http the status it answered with
     * @param string $body the response body, exactly as received
     */
    public static function fetched(string $url, int $http, string $body): self
    {
        return new self(self::SEEN, $url, $http, $body, '');
    }

    public function withHeaders(string ...$lines): self
    {
        return new self($this->state, $this->url, $this->http, $this->body, $this->reason, array_values($lines));
    }

    public static function absent(string $url, int $http): self
    {
        return new self(self::ABSENT, $url, $http, '', '');
    }

    /**
     * @param string $reason a machine reason code — never prose. English on the
     */
    public static function couldNotLook(string $url, string $reason, ?int $http = null): self
    {
        return new self(self::UNSEEN, $url, $http, '', $reason);
    }

    public static function notLookedAt(string $url = ''): self
    {
        return self::couldNotLook($url, 'not-looked-at');
    }

    public function isSeen(): bool
    {
        return $this->state === self::SEEN;
    }

    public function wasLookedAt(): bool
    {
        return $this->state !== self::UNSEEN;
    }

    public function answered404(): bool
    {
        return $this->state === self::ABSENT && $this->http === 404;
    }

    public function body(): string
    {
        return $this->body;
    }
}
