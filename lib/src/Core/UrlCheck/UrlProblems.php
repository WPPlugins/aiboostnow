<?php

/**
 * @package     AiBoost\V1\Core\UrlCheck
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\UrlCheck;

defined('ABSPATH') or die;

final class UrlProblems
{
    public const BROKEN = 'broken';

    public const REDIRECT = 'redirect';

    public const NOINDEX = 'noindex';

    public const THIN = 'thin';

    public const CANONICAL = 'canonical';

    /**
     * @var list<string>
     */
    public const CODES = [self::BROKEN, self::REDIRECT, self::NOINDEX, self::THIN, self::CANONICAL];

    /**
     * @return list<string>
     */
    public static function of(UrlVerdict $verdict): array
    {
        $out = [];

        if ($verdict->category === UrlVerdict::BROKEN || $verdict->category === UrlVerdict::UNREACHABLE) {
            $out[] = self::BROKEN;
        } elseif ($verdict->category === UrlVerdict::REDIRECT) {
            $out[] = self::REDIRECT;
        }

        if ($verdict->noindex) {
            $out[] = self::NOINDEX;
        }

        if ($verdict->thin) {
            $out[] = self::THIN;
        }

        if (\in_array($verdict->canonicalStatus, [UrlVerdict::CANON_MISSING, UrlVerdict::CANON_MANY, UrlVerdict::CANON_OFFSITE], true)) {
            $out[] = self::CANONICAL;
        }

        return $out;
    }
}
