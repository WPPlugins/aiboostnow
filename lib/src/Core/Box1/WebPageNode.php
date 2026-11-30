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

final class WebPageNode
{
    public function __construct(private readonly NodeIds $ids)
    {
    }

    /**
     * @param OwnerValue|ContentValue|null $name       the page's own title
     * @param string                       $language   IETF tag, '' when unknown
     * @param SchemaNode|null              $about      the business entity, when it is in the graph
     * @param SchemaNode|null              $breadcrumb the trail, when there is one
     * @param SchemaNode|null              $mainEntity what the page is primarily about — the `Article`
     */
    public function build(
        string $pageUrl,
        OwnerValue|ContentValue|null $name,
        string $language = '',
        ?SchemaNode $about = null,
        ?SchemaNode $breadcrumb = null,
        ?SchemaNode $mainEntity = null
    ): ?SchemaNode {
        if ($name === null || trim($pageUrl) === '') {
            return null;
        }

        $node = SchemaNode::of('WebPage', $this->ids->webPage($pageUrl));

        $node->set('name', $name);
        $node->set('url', DataValue::of($pageUrl, 'the page URL'));
        $node->setOrSkip('inLanguage', DataValue::orNull($language, 'an IETF language tag'));

        $node->setOrSkip('about', $this->pointerTo($about));
        $node->setOrSkip('breadcrumb', $this->pointerTo($breadcrumb));
        $node->setOrSkip('mainEntity', $this->pointerTo($mainEntity));

        $node->set('isPartOf', SchemaNode::reference('WebSite', $this->ids->website()));

        return $node;
    }

    private function pointerTo(?SchemaNode $target): ?SchemaNode
    {
        if ($target === null || $target->id() === '') {
            return null;
        }

        return SchemaNode::reference($target->type(), $target->id());
    }
}
