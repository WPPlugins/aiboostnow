<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Help\HelpDocument;
use AiBoost\V1\Core\Help\HelpTopics;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class HelpPage implements TaskHandler
{
    public function __construct(private readonly TextProviderPort $text)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $topic = $request->fields->cmd('topic');
        if (!HelpTopics::has($topic)) {
            return ['ok' => false, 'reason' => 'screen'];
        }

        $lead  = $this->resolve(HelpTopics::leadKey($topic));
        $lines = [];
        for ($n = 1; $n <= HelpTopics::MAX_LINES; $n++) {
            $line = $this->resolve(HelpTopics::lineKey($topic, $n));
            if ($line === '') {
                break;
            }
            $lines[] = $line;
        }

        $html = HelpDocument::render($lead, $lines);

        return [
            'ok'   => true,
            'data' => [
                'topic' => $topic,
                'state' => $html === '' ? 'unavailable' : 'ok',
                'title' => $this->resolve(HelpTopics::labelKey($topic)),
                'html'  => $html,
            ],
        ];
    }

    private function resolve(string $key): string
    {
        if ($key === '') {
            return '';
        }

        $text = $this->text->translate($key);

        return $text === $key ? '' : trim($text);
    }
}
