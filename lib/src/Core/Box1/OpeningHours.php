<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Text\DataValue;

defined('ABSPATH') or die;

final class OpeningHours
{
    public const DAYS = [
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
        'sun' => 'Sunday',
    ];

    public const PARTS = ['opens', 'closes', 'closed'];

    public const SPECIAL_SETTING = 'schema_special_hours';

    private const DAY_URI = 'https://schema.org/';

    private const SHUT_ALL_DAY = '00:00';

    /**
     * @phpstan-param array<string,mixed> $settings
     */
    public function __construct(private readonly array $settings)
    {
    }

    /**
     * @phpstan-return list<string>
     */
    public static function weeklyKeys(): array
    {
        $keys = [];
        foreach (array_keys(self::DAYS) as $day) {
            foreach (self::PARTS as $part) {
                $keys[] = self::keyFor($day, $part);
            }
        }

        return $keys;
    }

    public static function keyFor(string $day, string $part): string
    {
        return 'hours_' . trim($day) . '_' . trim($part);
    }

    /**
     * @phpstan-return list<SchemaNode>
     */
    public function weekly(): array
    {
        $windows  = [];
        $anyHours = false;

        foreach (self::DAYS as $day => $dayName) {
            if ($this->isMarkedClosed($day)) {
                $windows[$dayName] = [self::SHUT_ALL_DAY, self::SHUT_ALL_DAY];
                continue;
            }

            $opens  = $this->clockTime($this->raw(self::keyFor($day, 'opens')));
            $closes = $this->clockTime($this->raw(self::keyFor($day, 'closes')));
            if ($opens === null || $closes === null) {
                continue;
            }

            $windows[$dayName] = [$opens, $closes];
            $anyHours          = true;
        }

        if (!$anyHours) {
            return [];
        }

        $specs = [];
        foreach ($windows as $dayName => [$opens, $closes]) {
            $specs[] = SchemaNode::of('OpeningHoursSpecification')
                ->set('dayOfWeek', DataValue::of(self::DAY_URI . $dayName, 'a schema.org DayOfWeek member'))
                ->set('opens', DataValue::of($opens, 'a time of day'))
                ->set('closes', DataValue::of($closes, 'a time of day'));
        }

        return $specs;
    }

    /**
     * @phpstan-return list<SchemaNode>
     */
    public function special(): array
    {
        $specs = [];

        foreach (JsonRows::listOf($this->settings[self::SPECIAL_SETTING] ?? '') as $row) {
            $from = $this->calendarDate(JsonRows::text($row, 'from'));
            if ($from === null) {
                continue;
            }

            $through = $this->calendarDate(JsonRows::text($row, 'to')) ?? $from;

            if ($this->isTrue($row['closed'] ?? false)) {
                $opens  = self::SHUT_ALL_DAY;
                $closes = self::SHUT_ALL_DAY;
            } else {
                $opens  = $this->clockTime(JsonRows::text($row, 'opens'));
                $closes = $this->clockTime(JsonRows::text($row, 'closes'));
                if ($opens === null || $closes === null) {
                    continue;
                }
            }

            $specs[] = SchemaNode::of('OpeningHoursSpecification')
                ->set('opens', DataValue::of($opens, 'a time of day'))
                ->set('closes', DataValue::of($closes, 'a time of day'))
                ->set('validFrom', DataValue::of($from, 'a calendar date'))
                ->set('validThrough', DataValue::of($through, 'a calendar date'));
        }

        return $specs;
    }

    private function isMarkedClosed(string $day): bool
    {
        return $this->raw(self::keyFor($day, 'closed')) === '1';
    }

    private function clockTime(string $raw): ?string
    {
        $raw = trim($raw);
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $raw, $found) !== 1) {
            return null;
        }

        $hour   = (int) $found[1];
        $minute = (int) $found[2];
        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private function calendarDate(string $raw): ?string
    {
        $raw = trim($raw);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1 ? $raw : null;
    }

    private function isTrue(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1';
    }

    private function raw(string $key): string
    {
        $value = $this->settings[$key] ?? '';

        return \is_string($value) || \is_int($value) || \is_float($value) ? trim((string) $value) : '';
    }
}
