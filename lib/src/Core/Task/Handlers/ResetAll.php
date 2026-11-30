<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Settings\ResetWords;
use AiBoost\V1\Core\Settings\SettingsReset;
use AiBoost\V1\Core\Settings\SettingsUnreadableException;
use AiBoost\V1\Core\Task\Right;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class ResetAll implements TaskHandler
{
    /** @phpstan-param \Closure():SettingsReset $reset opened only once a Super User has typed a word that arms it */
    public function __construct(private readonly \Closure $reset)
    {
    }

    public function answer(TaskRequest $request): array
    {
        if (!$request->asker->may(Right::SuperUser)) {
            return ['ok' => false, 'reason' => Right::SuperUser->refusal()];
        }

        $typed = $request->posted->string('confirm');
        $scope = ResetWords::scopeFor($typed);
        if ($scope === null) {
            return ['ok' => false, 'reason' => 'confirm'];
        }

        try {
            ($this->reset)()->reset($scope);
        } catch (SettingsUnreadableException $e) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        return ['ok' => true, 'scope' => $scope->value];
    }
}
