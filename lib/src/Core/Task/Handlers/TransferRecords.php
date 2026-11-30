<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\Transfer\ImportRecordsPort;

defined('ABSPATH') or die;

final class TransferRecords implements TaskHandler
{
    public function __construct(private readonly ImportRecordsPort $records)
    {
    }

    public function answer(TaskRequest $request): array
    {
        return ['ok' => true, 'records' => $this->records->latest()];
    }
}
