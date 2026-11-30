<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Manifest\Field;
use AiBoost\V1\Core\Picker\PickerIds;
use AiBoost\V1\Core\Picker\PickerSourcePort;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PickerTitles implements TaskHandler
{
    public const MOST = 200;

    public function __construct(private readonly PickerSourcePort $source)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $picks = $request->fields->cmd('picks');
        if (!\in_array($picks, Field::PICKABLE, true)) {
            return ['ok' => false, 'reason' => 'picks'];
        }

        $ids = \array_slice(PickerIds::from($request->fields->string('ids')), 0, self::MOST);

        $items = [];
        foreach ($this->source->titles($picks, $ids) as $id => $title) {
            $items[] = ['id' => $id, 'title' => $title];
        }

        return ['ok' => true, 'items' => $items];
    }
}
