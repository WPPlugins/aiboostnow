<?php

/**
 * @package     AiBoost\V1\Core\Extensions
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Extensions;

defined('ABSPATH') or die;

final class OwnerFieldRowsAnswers
{
    /** @phpstan-return array<string,mixed> */
    public static function rows(OwnerFieldRows $rows): array
    {
        return ['ok' => true, 'rows' => $rows->all()];
    }

    /**
     * @phpstan-param list<string> $offered the languages a row may be typed in
     * @phpstan-return array<string,mixed>
     */
    public static function save(OwnerFieldRows $rows, mixed $submitted, array $offered): array
    {
        if (!\is_array($submitted) || $submitted === []) {
            return ['ok' => false, 'reason' => 'screen'];
        }

        $clean = [];
        foreach ($submitted as $field => $byLanguage) {
            if (!\is_array($byLanguage)) {
                return ['ok' => false, 'reason' => 'screen'];
            }
            foreach ($byLanguage as $language => $value) {
                if (!\is_string($value)) {
                    return ['ok' => false, 'reason' => 'screen'];
                }
                $clean[(string) $field][(string) $language] = $value;
            }
        }

        $answer = $rows->save($clean, $offered);

        return ['ok' => true, 'written' => $answer['written'], 'refused' => $answer['refused'], 'rows' => $rows->all()];
    }

    /** @phpstan-return array<string,mixed> */
    public static function remove(OwnerFieldRows $rows, bool $confirmed): array
    {
        if (!$confirmed) {
            return ['ok' => false, 'reason' => 'confirm'];
        }

        $removed = array_sum(array_map('count', $rows->all()));
        $rows->removeAll();

        return ['ok' => true, 'removed' => $removed, 'left' => array_sum(array_map('count', $rows->all()))];
    }
}
