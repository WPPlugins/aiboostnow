<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Settings\SettingsSourcePort;
use AiBoost\V1\Core\Settings\SettingsStore;

defined('ABSPATH') or die;

final class WordPressSettingsSource implements SettingsSourcePort
{
    public function __construct(private readonly \wpdb $db)
    {
    }

    public function readRawJson(): string
    {
        return (new WordPressSettingsRow($this->db, SettingsStore::ROW_KEY))->readRawJson();
    }
}
