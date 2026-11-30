<?php

/**
 * @package     AiBoost\V1\Core\Output
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Output;

use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerValue;
use AiBoost\V1\Core\Text\TextProviderPort;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class SlotEntry
{
    /**
     * @param bool $stampable May the level-two marker be written into this
     */
    public function __construct(
        public readonly string $slot,
        public readonly TextValue|DataValue|OwnerValue $content,
        public readonly string $source,
        public readonly bool $stampable = true
    ) {
    }

    public function languageKey(): string
    {
        return $this->content instanceof TextValue ? $this->content->key() : '';
    }

    public function isOwners(): bool
    {
        return $this->content instanceof OwnerValue;
    }

    public function render(TextProviderPort $provider): string
    {
        return $this->content instanceof TextValue
            ? $this->content->render($provider)
            : $this->content->value();
    }
}
