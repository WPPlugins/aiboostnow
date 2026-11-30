<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

interface SiteFilesPort
{
    public function baseUrl(): string;

    public function pinnedBaseUrl(): string;

    public function exists(string $name): bool;

    public function read(string $name): ?string;

    public function write(string $name, string $contents): bool;

    public function isWritable(string $name): bool;

    public function delete(string $name): bool;
}
