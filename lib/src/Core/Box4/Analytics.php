<?php

/**
 * @package     AiBoost\V1\Core\Box4
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box4;

use AiBoost\V1\Core\Output\BodyBlock;
use AiBoost\V1\Core\Output\HeadBlock;
use AiBoost\V1\Core\Output\Section;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class Analytics
{
    public const SOURCE = 'core';

    private bool $applied = false;

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<TrackingTagsPort> $tracking
     */
    public function __construct(
        private readonly array $settings,
        private readonly string $currentUrl,
        private readonly ?TagConsentPort $consent = null,
        private readonly array $tracking = []
    ) {
    }

    public function apply(HeadBlock $head, BodyBlock $body, TextProviderPort $text): void
    {
        if ($this->applied) {
            return;
        }
        $this->applied = true;

        $hide = (string) ($this->settings['hide_comments'] ?? '') === '1';

        $parts = [];

        $verification = VerificationTags::build($this->settings);
        if ($verification !== '') {
            $parts[] = $verification;
        }

        foreach ($this->tracking as $port) {
            foreach ($port->tags($head, $body, $text, $this->currentUrl, $this->consent, $hide) as $part) {
                $parts[] = $part;
            }
        }

        $markup = trim(implode("\n", $parts));
        if ($markup === '') {
            return;
        }

        $head->pushSection(
            Section::ANALYTICS,
            DataValue::of($markup, 'verification meta tags and tracking scripts — ids, URLs and JavaScript'),
            self::SOURCE
        );
    }
}
