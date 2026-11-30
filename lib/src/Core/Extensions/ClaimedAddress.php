<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

final class ClaimedAddress
{
    private function __construct(
        public readonly string $path,
        public readonly ?string $page = null
    ) {
    }

    /** @phpstan-param string $path the address as Core asked it: relative to the site's base, no leading slash, no query */
    public static function of(string $path): self
    {
        return new self($path);
    }

    /**
     * @phpstan-param string $path the address as Core asked it
     * @phpstan-param string $page the page this address is a copy of, relative to the site's base: Core routes it and the tree writes the answer
     */
    public static function ofPage(string $path, string $page): self
    {
        return new self($path, $page);
    }

    public function isPageCopy(): bool
    {
        return $this->page !== null;
    }

    /** @phpstan-param string $requested the request's own path, which ends in this address */
    public function pageAt(string $requested): string
    {
        return substr($requested, 0, \strlen($requested) - \strlen($this->path) + \strlen((string) $this->page));
    }
}
