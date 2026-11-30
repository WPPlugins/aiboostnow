<?php

/**
 * @package     AiBoost\V1\Core\Host
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Host;

defined('ABSPATH') or die;

final class AddressWords
{
    /**
     * @phpstan-param list<string>       $routingVariables
     * @phpstan-param list<string>       $unroutedAddressVariables
     * @phpstan-param array<string,int>  $pagingVariablesToTheirFirstPage
     * @phpstan-param list<string>       $contentSelectingVariables
     * @phpstan-param list<string>       $searchFilterVariables
     * @phpstan-param list<string>       $viewOnlyVariables
     */
    public function __construct(
        public readonly array $routingVariables = [],
        public readonly array $unroutedAddressVariables = [],
        public readonly array $pagingVariablesToTheirFirstPage = [],
        public readonly array $contentSelectingVariables = [],
        public readonly string $searchQueryVariable = '',
        public readonly array $searchFilterVariables = [],
        public readonly array $viewOnlyVariables = [],
    ) {
    }
}
