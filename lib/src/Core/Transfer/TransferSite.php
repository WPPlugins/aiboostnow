<?php

/**
 * @package     AiBoost\V1\Core\Transfer
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Transfer;

defined('ABSPATH') or die;

final class TransferSite
{
    /**
     * @phpstan-param string               $cms      the CMS this site runs, as a file's meta.cms names it
     * @phpstan-param array<string,string> $cmsNames every CMS AI Boost runs on, as meta.cms names it => what an owner calls it
     * @phpstan-param string               $unmarked the CMS a file that names none was written on
     */
    public function __construct(
        public readonly string $cms,
        public readonly array $cmsNames,
        public readonly string $unmarked,
        public readonly PickedItemsPort $items
    ) {
    }
}
