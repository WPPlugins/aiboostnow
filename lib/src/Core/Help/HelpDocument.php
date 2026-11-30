<?php

/**
 * @package     AiBoost\V1\Core\Help
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Help;

defined('ABSPATH') or die;

final class HelpDocument
{
    public const GROUP_OPENER = '# ';

    /**
     * @phpstan-param list<string> $lines
     */
    public static function render(string $lead, array $lines): string
    {
        $out = '';

        $lead = trim($lead);
        if ($lead !== '') {
            $out .= '<p>' . self::text($lead) . '</p>';
        }

        $heading = '';
        $items   = '';

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, self::GROUP_OPENER)) {
                $out    .= self::group($heading, $items);
                $heading = trim(substr($line, \strlen(self::GROUP_OPENER)));
                $items   = '';

                continue;
            }

            $items .= '<li>' . self::boldToTheColon($line) . '</li>';
        }

        return $out . self::group($heading, $items);
    }

    private static function group(string $heading, string $items): string
    {
        if ($items === '') {
            return '';
        }

        $out = $heading === '' ? '' : '<h4>' . self::text($heading) . '</h4>';

        return $out . '<ul>' . $items . '</ul>';
    }

    private static function boldToTheColon(string $line): string
    {
        $at = mb_strpos($line, ': ');
        if ($at === false || $at === 0) {
            return self::text($line);
        }

        return '<strong>' . self::text(mb_substr($line, 0, $at)) . '</strong>'
            . self::text(mb_substr($line, $at));
    }

    private static function text(string $text): string
    {
        $escaped = self::escape($text);

        return (string) preg_replace('~`([^`]+)`~u', '<code>$1</code>', $escaped);
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
