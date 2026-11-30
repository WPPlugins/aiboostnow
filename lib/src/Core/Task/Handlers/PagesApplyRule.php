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

defined('ABSPATH') or die;

final class PagesApplyRule implements TaskHandler
{
    public function __construct(private readonly PagesTable $table)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $reach = $this->table->reachOfTheChange($request->fields);
        if ($reach === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        foreach ($reach as $key) {
            [$kind, $id] = explode('#', $key, 2);
            if ($request->asker->mayEdit($kind, (int) $id)) {
                $this->table->robots->write($kind, (int) $id, '');
            }
        }

        return ['ok' => true, 'count' => \count($reach)];
    }
}
