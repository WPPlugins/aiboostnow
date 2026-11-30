<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerValue;

defined('ABSPATH') or die;

final class WebSiteNode
{
    public function __construct(
        private readonly NodeIds $ids,
        private readonly BusinessEntityNode $business
    ) {
    }

    public function build(string $homeUrl, OwnerValue|ContentValue|null $name): ?SchemaNode
    {
        if ($name === null) {
            return null;
        }

        $node = SchemaNode::of('WebSite', $this->ids->website());
        $node->set('name', $name);
        $node->setOrSkip('url', DataValue::orNull(rtrim($homeUrl, '/') . '/', 'the site home URL'));
        $node->setOrSkip('publisher', $this->business->reference());

        return $node;
    }
}
