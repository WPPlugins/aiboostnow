<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Extensions\OwnerFieldRows;
use AiBoost\V1\Core\Extensions\OwnerFieldRowsAnswers;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class OwnerFieldRowsSave implements TaskHandler
{
    /**
     * @phpstan-param \Closure():?OwnerFieldRows $rows the extension's rows; null where this install does not build them
     * @phpstan-param \Closure():list<string> $offered the languages a row may be typed in
     */
    public function __construct(private readonly \Closure $rows, private readonly \Closure $offered)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $rows = ($this->rows)();
        if ($rows === null) {
            return ['ok' => false, 'reason' => 'screen'];
        }

        return OwnerFieldRowsAnswers::save($rows, $request->posted->exists('rows') ? $request->posted->array('rows') : null, ($this->offered)());
    }
}
