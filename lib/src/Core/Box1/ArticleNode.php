<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Cms\ArticleFacts;
use AiBoost\V1\Core\Language\LanguageCodes;
use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;

defined('ABSPATH') or die;

final class ArticleNode
{
    public function __construct(
        private readonly NodeIds $ids,
        private readonly BusinessEntityNode $business,
        private readonly LanguageCodes $languageCodes = new LanguageCodes()
    ) {
    }

    /**
     * @param string $articleUrl      the article's own URL, query and fragment already
     * @param string $pageLanguage    the language the page is being served in — used
     * @param SchemaNode|null $webPage the page node this article sits on, when there is one
     */
    public function build(
        ArticleFacts $facts,
        string $articleUrl,
        string $pageLanguage = '',
        ?SchemaNode $webPage = null
    ): ?SchemaNode {
        $headline = ContentValue::orNull('article', $facts->id, 'title', $facts->title);
        if ($headline === null) {
            return null;
        }

        $node = SchemaNode::of(
            $facts->isBlogPosting ? 'BlogPosting' : 'Article',
            $this->ids->article($articleUrl)
        );

        $node->set('headline', $headline);
        $node->set('name', $headline);
        $node->setOrSkip('url', DataValue::orNull($articleUrl, 'the article URL'));
        $node->setOrSkip('description', ContentValue::orNull('article', $facts->id, 'metadesc', $facts->description));
        $node->setOrSkip(
            'articleSection',
            ContentValue::orNull('article', $facts->id, 'category', $facts->categoryName)
        );
        $node->setOrSkip(
            'inLanguage',
            DataValue::orNull(
                $this->languageCodes->documentCode($facts->language !== '' ? $facts->language : $pageLanguage),
                'an IETF language tag'
            )
        );
        $node->setOrSkip('datePublished', DataValue::orNull($facts->publishedAt, 'an ISO-8601 date'));
        $node->setOrSkip('dateCreated', DataValue::orNull($facts->createdAt, 'an ISO-8601 date'));
        $node->setOrSkip('dateModified', DataValue::orNull($facts->modifiedAt, 'an ISO-8601 date'));
        $node->setOrSkip('image', DataValue::orNull($facts->imageUrl, 'an image URL'));
        $node->setOrSkip('author', $this->author($facts, $articleUrl));
        $node->setOrSkip('publisher', $this->business->reference());
        $node->setOrSkip('interactionStatistic', $this->readCount($facts));

        if ($webPage !== null && $webPage->id() !== '') {
            $node->set('isPartOf', SchemaNode::reference($webPage->type(), $webPage->id()));
        }

        return $node;
    }

    private function readCount(ArticleFacts $facts): ?SchemaNode
    {
        if ($facts->hits <= 0) {
            return null;
        }

        return SchemaNode::of('InteractionCounter')
            ->set('interactionType', DataValue::of('https://schema.org/ReadAction', 'a schema.org Action type'))
            ->set('userInteractionCount', DataValue::ofInt($facts->hits, 'a count'));
    }

    private function author(ArticleFacts $facts, string $articleUrl): ?SchemaNode
    {
        $name = ContentValue::orNull('article', $facts->id, 'author_name', $facts->authorName);
        if ($name === null) {
            return null;
        }

        return SchemaNode::of('Person', $this->ids->author($articleUrl))->set('name', $name);
    }
}
