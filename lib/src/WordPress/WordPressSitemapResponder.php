<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class WordPressSitemapResponder
{
    /** @phpstan-param (\Closure(int,array<string,string>,string):void)|null $emit */
    public function __construct(private readonly ?\Closure $emit = null)
    {
    }

    public function send(string $xml): void
    {
        $this->emit(200, ['Content-Type' => 'application/xml; charset=utf-8', 'X-Content-Type-Options' => 'nosniff', 'X-Robots-Tag' => 'noindex'], $xml);
    }

    public function redirect(string $to): void
    {
        $this->emit(301, ['Location' => $to, 'X-Redirect-By' => 'AI Boost'], '');
    }

    /** @phpstan-param array<string,string> $headers */
    private function emit(int $status, array $headers, string $body): void
    {
        if ($this->emit !== null) {
            ($this->emit)($status, $headers, $body);

            return;
        }

        if (!headers_sent()) {
            status_header($status);
            foreach ($headers as $name => $value) {
                header($name . ': ' . $value, true);
            }
        }
        echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the body is the sitemap XML Core built, sent as application/xml; escaping it would break the XML.
        exit;
    }
}
