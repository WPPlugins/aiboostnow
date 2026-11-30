<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Page\RobotsChoice;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PagesIndexing implements TaskHandler
{
    public function __construct(private readonly PagesTable $table)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $table  = $this->table;
        $kind   = $request->fields->word('kind');
        $id     = $request->fields->int('id');
        $choice = $request->fields->word('choice');

        if (!RobotsChoice::isState($choice)) {
            return ['ok' => false, 'reason' => 'bad-choice'];
        }
        if (!$table->robots::canWrite($kind, $id)) {
            return ['ok' => false, 'reason' => 'not-writable'];
        }

        if (!$request->asker->mayEdit($kind, $id)) {
            return ['ok' => false, 'reason' => 'forbidden'];
        }

        $read = $table->store->read();
        if ($read->isUnreadable()) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        if (!$table->isEnumerated($read->settings(), $kind, $id)) {
            return ['ok' => false, 'reason' => 'unknown-row'];
        }

        $written = $table->robots->write($kind, $id, RobotsChoice::apply($choice));

        if (!$written['ok']) {
            return ['ok' => false, 'reason' => $written['reason']];
        }

        return ['ok' => true, 'row' => $table->rowAfterWrite($read->settings(), $kind, $id)];
    }
}
