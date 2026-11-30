<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Host\HostFacts;

defined('ABSPATH') or die;

final class WriterMarks
{
    public const FILE = 'file';

    public const FILE_HEADERS = 'file-headers';

    /** @phpstan-return array<string,list<array{pattern:string,nameKey:string,source:string}>> */
    public static function marks(): array
    {
        return HostFacts::otherWriters()->marks;
    }

    public static function nameKey(string $family, string $bytes): string
    {
        foreach (self::marks()[$family] ?? [] as $mark) {
            if (preg_match($mark['pattern'], $bytes) === 1) {
                return $mark['nameKey'];
            }
        }

        return '';
    }

    /**
     * @phpstan-param array<string,string> $params
     * @phpstan-return array{0:string,1:array<string,string>} the sentence for this writer, and its params
     */
    public static function sentence(string $name, string $unnamed, string $named, array $params = []): array
    {
        return $name === '' ? [$unnamed, $params] : [$named, $params + ['extension' => $name]];
    }

    public static function ofFile(Artefact $file): string
    {
        $name = self::nameKey(self::FILE, $file->body());

        return $name !== '' ? $name : self::nameKey(self::FILE_HEADERS, implode("\n", $file->headers));
    }
}
