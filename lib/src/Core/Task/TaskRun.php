<?php

/**
 * @package     AiBoost\V1\Core\Task
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task;

use AiBoost\V1\Core\Api\FailureReason;
use AiBoost\V1\Core\Log\ErrorLogPort;
use AiBoost\V1\Core\Log\LogEntry;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Log\Severity;
use AiBoost\V1\Core\Served\CachedPagesPort;
use AiBoost\V1\Core\Served\PageCacheAfterAnAnswer;
use AiBoost\V1\Core\Settings\SettingsRaceLostException;

defined('ABSPATH') or die;

final class TaskRun
{
    public const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

    /** @phpstan-param \Closure():array<string,mixed> $settings the stored settings, read only when a failure is to be logged */
    public function __construct(
        private readonly CachedPagesPort $cachedPages,
        private readonly ErrorLogPort $errorLog,
        private readonly \Closure $settings,
        private readonly string $source
    ) {
    }

    /**
     * @phpstan-param \Closure():array<string,mixed> $work
     * @phpstan-return array<string,mixed>
     */
    public function answer(string $task, string $method, bool $writes, \Closure $work): array
    {
        $payload = $this->run($task, $work);

        if ($writes) {
            (new PageCacheAfterAnAnswer($this->cachedPages, function (\Throwable $e) use ($task): void {
                $this->recordFailure($task, $e);
            }))->settle($method, $payload);
        }

        return self::reasonNamesTheWork($task, $payload);
    }

    /**
     * @phpstan-param \Closure():array<string,mixed> $work
     * @phpstan-return array<string,mixed>
     */
    private function run(string $task, \Closure $work): array
    {
        try {
            return $work();
        } catch (SettingsRaceLostException $e) {
            return ['ok' => false, 'reason' => 'conflict'];
        } catch (\Throwable $e) {
            $this->recordFailure($task, $e);

            return ['ok' => false, 'reason' => 'write'];
        }
    }

    /**
     * @phpstan-param  array<string,mixed> $payload
     * @phpstan-return array<string,mixed>
     */
    private static function reasonNamesTheWork(string $task, array $payload): array
    {
        if (($payload['ok'] ?? null) === true || !\is_string($payload['reason'] ?? null)) {
            return $payload;
        }

        $payload['reason'] = FailureReason::forTask($task, (string) $payload['reason']);

        return $payload;
    }

    private function recordFailure(string $task, \Throwable $e): void
    {
        try {
            if (!LogPolicy::enabled(($this->settings)())) {
                return;
            }

            $this->errorLog->write(LogEntry::ofThrowable(
                Severity::ERROR,
                $e,
                [],
                $task !== '' ? $task : $this->source,
                bin2hex(random_bytes(8))
            ));
        } catch (\Throwable) {
        }
    }
}
