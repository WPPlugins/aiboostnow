<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Log\ErrorLogReadPort;
use AiBoost\V1\Core\Log\LogQuery;
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class DebugEvents implements TaskHandler
{
    public function __construct(private readonly ErrorLogReadPort $log)
    {
    }

    public function answer(TaskRequest $request): array
    {
        if (!$request->asker->may(Right::SuperUser)) {
            return ['ok' => false, 'reason' => Right::SuperUser->refusal()];
        }

        $why = $this->log->unusableReason();
        if ($why !== '') {
            return ['ok' => false, 'reason' => $why];
        }

        $fields = $request->fields;
        $query  = LogQuery::of(
            $fields->string('severity'),
            $fields->string('source'),
            $fields->string('q'),
            $fields->int('limit', LogQuery::DEFAULT_LIMIT),
            $fields->int('offset'),
            $fields->string('origin', LogQuery::ORIGIN_ANY)
        );

        $read = $this->log->read($query);

        if ($read['failed']) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        return [
            'ok'      => true,
            'rows'    => $read['rows'],
            'total'   => $read['total'],
            'sources' => $read['sources'],
            'limit'   => $query->limit,
            'offset'  => $query->offset,
            'summary' => $this->log->summary(),
        ];
    }
}
