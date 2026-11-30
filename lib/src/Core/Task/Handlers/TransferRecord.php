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

final class TransferRecord implements TaskHandler
{
    public function __construct(private readonly ImportRecordsPort $records)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $record = $this->records->one($request->fields->int('id', 0));

        return $record === null
            ? ['ok' => false, 'reason' => 'read']
            : ['ok' => true, 'record' => $record, 'filename' => 'aiboost-import-' . substr((string) ($record['ranAt'] ?? ''), 0, 10) . '.json'];
    }
}
