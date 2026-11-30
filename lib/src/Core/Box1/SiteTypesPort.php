<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Extensions\ExtensionSlot;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\OwnerValue;

defined('ABSPATH') or die;

#[ExtensionSlot('site_types', ExtensionSlots::APPEND)]
interface SiteTypesPort
{
    /** @phpstan-return list<SchemaNode> */
    public function businessNodes(NodeIds $ids, BusinessEntityNode $business, string $type): array;

    /** @phpstan-return array<string,array{0:string,1:list<string>,2:string,3:array<string,string>}> */
    public function detailRows(): array;

    /** @phpstan-return list<string> */
    public function detailKeysFor(string $type): array;

    /** @phpstan-return OwnerValue|DataValue|SchemaNode|list<OwnerValue|DataValue|SchemaNode>|null */
    public function detailValue(string $key, string $raw, OwnerTextPort $owner, NodeIds $ids): OwnerValue|DataValue|SchemaNode|array|null;
}
