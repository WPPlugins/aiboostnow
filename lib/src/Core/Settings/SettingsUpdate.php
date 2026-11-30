<?php

/**
 * @package     AiBoost\V1\Core\Settings
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Settings;

defined('ABSPATH') or die;

final class SettingsUpdate
{
    public function __construct(private readonly SettingsWritePort $writer)
    {
    }

    /** @phpstan-param array<string,mixed> $changed */
    public function apply(StoredSettings $asRead, array $changed): void
    {
        $after = $asRead->settings();

        foreach ($changed as $key => $value) {
            $after[$key] = $value;
        }

        $after = AiSearchSwitchOnPolicy::settledBy($asRead->settings(), $after);

        $json = json_encode($after, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            throw new \RuntimeException('the settings could not be encoded as JSON, so nothing was written');
        }

        if ($json === $asRead->rawJson()) {
            return;
        }

        if (!$this->writer->writeIfUnmoved($asRead->rawJson(), $json)) {
            throw new SettingsRaceLostException(
                'the stored settings moved between the read and the write, so nothing was written'
            );
        }
    }
}
