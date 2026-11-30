<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Cms\BreadcrumbStep;
use AiBoost\V1\Core\Text\ContentValue;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class BreadcrumbNode
{
    public const KEY_HOME = 'AIBOOST_V1_BOX1_BREADCRUMB_HOME';

    public function __construct(private readonly NodeIds $ids)
    {
    }

    /**
     * @param list<BreadcrumbStep> $trail the host's pathway, Home excluded
     */
    public function build(array $trail, string $homeUrl, string $pageUrl, ?BreadcrumbStep $languageHome = null): ?SchemaNode
    {
        $home      = rtrim($homeUrl, '/') . '/';
        $firstUrl  = $languageHome === null ? '' : trim($languageHome->url);
        $firstName = $languageHome === null
            ? null
            : ContentValue::orNull('menu', 1, 'breadcrumb_step', $this->plainText($languageHome->label));
        $items     = [
            SchemaNode::of('ListItem')
                ->set('position', DataValue::ofInt(1, 'a list position'))
                ->set('name', $firstName ?? TextValue::ofKey(self::KEY_HOME))
                ->set('item', DataValue::of($firstUrl !== '' ? $firstUrl : $home, 'the page language\'s home URL, or the site home URL')),
        ];

        $lastWithLabel = -1;
        foreach ($trail as $index => $step) {
            if ($this->plainText($step->label) !== '') {
                $lastWithLabel = $index;
            }
        }

        $position = 2;
        foreach ($trail as $index => $step) {
            $label = ContentValue::orNull('menu', $position, 'breadcrumb_step', $this->plainText($step->label));
            if ($label === null) {
                continue;
            }

            $item = SchemaNode::of('ListItem')
                ->set('position', DataValue::ofInt($position, 'a list position'))
                ->set('name', $label);

            $url = $index === $lastWithLabel ? '' : $this->absolute($step->url, $home);
            $item->setOrSkip('item', DataValue::orNull($url, 'a breadcrumb URL'));

            $items[] = $item;
            $position++;
        }

        if (\count($items) <= 1) {
            return null;
        }

        return SchemaNode::of('BreadcrumbList', $this->ids->breadcrumb($pageUrl))
            ->set('itemListElement', $items);
    }

    private function plainText(string $label): string
    {
        $text = html_entity_decode(strip_tags($label), ENT_QUOTES, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)));
    }

    private function absolute(string $url, string $home): string
    {
        $url = trim($url);
        if ($url === '' || $url === 'index.php') {
            return '';
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return rtrim($home, '/') . '/' . ltrim($url, '/');
    }
}
