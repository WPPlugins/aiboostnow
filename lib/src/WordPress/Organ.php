<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

final class Organ
{
    /**
     * @phpstan-param array<class-string,\Closure(WordPressContainer):object> $host the ports a docked tree asks Dock::host() for
     * @phpstan-param (\Closure(WordPressContainer):void)|null $hooks
     * @phpstan-param (\Closure(WordPressContainer):void)|null $activate
     * @phpstan-param (\Closure(WordPressContainer):void)|null $deactivate
     * @phpstan-param (\Closure(WordPressContainer):void)|null $uninstall
     * @phpstan-param array<string,\Closure(WordPressContainer):void> $reset reset target => what this organ clears for it
     * @phpstan-param (\Closure(WordPressContainer):bool)|null $fill pushes into the page's blocks before the template runs; true when its seal may still add to them
     * @phpstan-param (\Closure(WordPressContainer,string):void)|null $seal reads the delivered page before the blocks are spliced
     * @phpstan-param array<string,WordPressTask> $tasks the admin's tasks this organ answers, by the name api.js sends
     * @phpstan-param array<string,list<WordPressField>> $fields edit screen (WordPressField::ON_POST, ON_TERM, ON_USER) => the values this organ's half publishes
     * @phpstan-param (\Closure():array<string,string>)|null $suggests extension id => why, for each extension Site Health suggests because this site runs what it reads
     */
    public function __construct(
        public readonly string $name,
        public readonly array $host = [],
        public readonly ?\Closure $hooks = null,
        public readonly ?\Closure $activate = null,
        public readonly ?\Closure $deactivate = null,
        public readonly ?\Closure $uninstall = null,
        public readonly array $reset = [],
        public readonly ?\Closure $fill = null,
        public readonly ?\Closure $seal = null,
        public readonly array $tasks = [],
        public readonly array $fields = [],
        public readonly ?\Closure $suggests = null,
    ) {
    }
}
