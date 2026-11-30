<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Inventory\AddressRow;
use AiBoost\V1\Core\Inventory\InventoryPage;
use AiBoost\V1\Core\Page\RobotsChoice;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PagesInventory implements TaskHandler
{
    public function __construct(private readonly PagesTable $table)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $table = $this->table;
        $read  = $table->store->read();
        if ($read->isUnreadable()) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $settings  = $table->published($read->settings());
        $inventory = $table->inventory($settings);

        $served = $table->served($settings);
        $items  = $served->items();

        $direct = $table->robots->read(PagesTable::idsByKind($items));

        $fields  = $request->fields;
        $search  = trim($fields->string('q'));
        $kind    = $fields->word('kind');
        $handSet = $fields->int('handset') === 1;
        $group   = $fields->word('group');
        $offset  = max(0, $fields->int('offset'));
        $limit   = $fields->int('limit', PagesTable::DEFAULT_LIMIT);
        $limit   = $limit > 0 ? min($limit, PagesTable::MAX_LIMIT) : PagesTable::DEFAULT_LIMIT;

        $measured = $table->scans->latestByUrl();
        $page     = InventoryPage::of(
            $inventory->eachRow($items, $direct, $table->robots::writableKinds(), $served),
            $measured,
            $search,
            $kind,
            $handSet,
            $group,
            $offset,
            $limit
        );

        return [
            'ok'            => true,
            'rows'          => array_map(static fn (AddressRow $row): array => PagesTable::withMeasured($row, $measured), $page->shown),
            'total'         => $page->total,
            'found'         => $page->found,
            'offset'        => $offset,
            'limit'         => $limit,
            'groups'        => $page->groups,
            'scanned'       => $page->scanned,
            'everScanned'   => $page->everScanned,
            'newestReading' => $page->newestReading,
            'kinds'         => $page->kinds,
            'handSet'       => $page->handSet,
            'siteDefault'   => RobotsChoice::siteDefault($table->siteRobots->siteRobots()),
        ];
    }
}
