<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Box0\AdvancedSeoPort;
use AiBoost\V1\Core\Host\HostTrait;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\IndexingAdvice;
use AiBoost\V1\Core\Page\IndexingPagesPort;
use AiBoost\V1\Core\Page\KeptOutPagesPort;
use AiBoost\V1\Core\Page\PageGroupsPort;
use AiBoost\V1\Core\Page\SiteRobotsPort;
use AiBoost\V1\Core\Page\SiteShapePort;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class IndexingScan implements TaskHandler
{
    /**
     * @phpstan-param \Closure():bool $holdOpens
     * @phpstan-param \Closure():?PageGroupsPort $groups null while the site's extensions cannot be read
     * @phpstan-param \Closure(array<string,mixed>):list<AdvancedSeoPort> $advancedSeo
     * @phpstan-param list<HostTrait> $hostTraits the archives the host lists
     * @phpstan-param (\Closure(array<string,mixed>):list<KeptOutPagesPort>)|null $keptOut the pages kept out of search whatever the owner's settings say
     */
    public function __construct(
        private readonly SettingsStore $store,
        private readonly \Closure $holdOpens,
        private readonly IndexingPagesPort $pages,
        private readonly \Closure $groups,
        private readonly SiteRobotsPort $siteRobots,
        private readonly \Closure $advancedSeo,
        private readonly SiteShapePort $shape,
        private readonly array $hostTraits,
        private readonly ?\Closure $keptOut = null
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $read = $this->store->read();
        if ($read->isUnreadable()) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $groups = ($this->groups)();
        if ($groups === null) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $settings = Hold::published($read->settings(), $this->holdOpens);
        $menu     = $this->pages->menuItems();

        return ['ok' => true, 'truncated' => $menu['truncated'], 'scanned' => $menu['total']]
            + IndexingAdvice::assess(
                $settings,
                $menu['items'],
                $groups,
                $this->siteRobots->siteRobots(),
                IndexabilityPolicy::fromSettings($settings, ($this->advancedSeo)($settings))->withSiteShape(
                    $this->shape->basePath(),
                    $this->shape->sefLanguagePrefixes(),
                    $this->shape->sefServedBare()
                ),
                $this->hostTraits,
                ...($this->keptOut === null ? [] : ($this->keptOut)($settings))
            );
    }
}
