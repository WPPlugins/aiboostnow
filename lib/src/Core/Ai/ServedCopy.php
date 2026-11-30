<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

use AiBoost\V1\Core\Page\PageContext;

defined('ABSPATH') or die;

final class ServedCopy
{
    /**
     * @phpstan-param \Closure(string):string $body the page as the host rendered it in, the copy out, '' when the page gives none
     * @phpstan-param \Closure(?PageContext):array<string,string> $headers sent with the copy of the page the host resolved, null when it could not
     * @phpstan-param array<string,string> $missingHeaders sent with the 404 when the copy came out empty
     */
    public function __construct(
        private readonly \Closure $body,
        private readonly \Closure $headers,
        public readonly array $missingHeaders
    ) {
    }

    public function body(string $renderedHtml): string
    {
        return ($this->body)($renderedHtml);
    }

    /** @phpstan-return array<string,string> */
    public function headers(?PageContext $page): array
    {
        return ($this->headers)($page);
    }
}
