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
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class OwnerFieldRowsRemove implements TaskHandler
{
    /** @phpstan-param \Closure():?OwnerFieldRows $rows the extension's rows; null where this install does not build them */
    public function __construct(private readonly \Closure $rows)
    {
    }

    public function answer(TaskRequest $request): array
    {
        if (!$request->asker->may(Right::SuperUser)) {
            return ['ok' => false, 'reason' => Right::SuperUser->refusal()];
        }

        $confirmed = $request->posted->int('confirm') === 1;
        $rows      = ($this->rows)();

        return $rows === null ? ['ok' => false, 'reason' => 'screen'] : OwnerFieldRowsAnswers::remove($rows, $confirmed);
    }
}
