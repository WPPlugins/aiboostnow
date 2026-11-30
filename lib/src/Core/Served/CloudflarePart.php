<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class CloudflarePart
{
    private const BEGIN = '# begin cloudflare managed content';
    private const END   = '# end cloudflare managed content';

    private function __construct(
        private readonly RobotsTxtReader $inside,
        private readonly RobotsTxtReader $outside,
        private readonly string $marker
    ) {
    }

    public static function of(string $file): self
    {
        $inside  = [];
        $outside = [];
        $marker  = '';
        $open    = false;

        foreach (preg_split('/\r\n|\r|\n/', $file) ?: [] as $line) {
            $text = strtolower(trim($line));
            if (!$open && $text === self::BEGIN) {
                $open      = true;
                $marker    = $marker === '' ? trim($line) : $marker;
                $outside[] = '';
                continue;
            }
            if ($open) {
                $open      = $text !== self::END;
                $inside[]  = $line;
                $outside[] = '';
                continue;
            }
            $outside[] = $line;
        }

        return new self(new RobotsTxtReader(implode("\n", $inside)), new RobotsTxtReader(implode("\n", $outside)), $marker);
    }

    public function isPresent(): bool
    {
        return $this->marker !== '';
    }

    public function marker(): string
    {
        return $this->marker;
    }

    public function blocks(string $userAgent, string $governedBy): bool
    {
        if (!$this->isPresent()) {
            return false;
        }

        $evaluated = $this->inside->evaluate($userAgent);

        return $evaluated['blocked'] && $evaluated['agent'] === $governedBy;
    }

    public function outside(): RobotsTxtReader
    {
        return $this->outside;
    }
}
