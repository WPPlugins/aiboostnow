<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Admin\DebugHostPort;

defined('ABSPATH') or die;

final class WordPressDebugHost implements DebugHostPort
{
    public const CMS_VERSION_KEY = 'joomla';

    public const SHIPPED_ROBOTS_KEY = 'joomlaDefault';

    public const SHIPPED_ROBOTS_CHOICE = 'joomla-default';

    /** @phpstan-param array<string,mixed> $server */
    public function __construct(
        private readonly WordPressContainer $container,
        private readonly array $server
    ) {
    }

    public function cmsVersionKey(): string
    {
        return self::CMS_VERSION_KEY;
    }

    public function cmsVersion(): string
    {
        return (string) ($GLOBALS['wp_version'] ?? '');
    }

    public function runningVersion(): string
    {
        return $this->container->runningVersion();
    }

    public function serverSoftware(): string
    {
        return (string) ($this->server['SERVER_SOFTWARE'] ?? '');
    }

    public function plugins(): array
    {
        return [];
    }

    public function shippedRobotsKey(): string
    {
        return self::SHIPPED_ROBOTS_KEY;
    }

    public function shippedRobotsChoice(): string
    {
        return self::SHIPPED_ROBOTS_CHOICE;
    }

    public function logTable(): string
    {
        return $this->container->errorLog()->tableName();
    }
}
