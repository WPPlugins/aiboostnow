<?php

/**
 * @package     AiBoost\V1\Core\Box0
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box0;

use AiBoost\V1\Core\Page\PageContext;
use AiBoost\V1\Core\Page\PageType;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\OwnerValue;

defined('ABSPATH') or die;

final class TemplateResolver
{
    public const FALLBACK_TYPE = 'default';

    /**
     * @var list<string>
     */
    public const PAGE_TYPES = ['home', 'article', 'category', 'search', 'tag', self::FALLBACK_TYPE];

    public static function pageTypeKey(PageContext $page): string
    {
        if ($page->isHomepage) {
            return 'home';
        }

        return match ($page->type) {
            PageType::ARTICLE  => 'article',
            PageType::CATEGORY => 'category',
            PageType::SEARCH   => 'search',
            PageType::TAG      => 'tag',
            default            => 'default',
        };
    }

    /**
     * @param OwnerTextPort $owner  the keyed lookup — v1 reads the site's one
     * @param string        $prefix TemplateTokens::TITLE_PREFIX | ::META_DESC_PREFIX
     * @param string        $pageTypeKey one of {@see PAGE_TYPES}
     * @return OwnerValue|null NULL when nothing may be applied — no template at
     */
    public static function resolve(OwnerTextPort $owner, string $prefix, string $pageTypeKey): ?OwnerValue
    {
        $chain = [$prefix . '_' . $pageTypeKey];
        if ($pageTypeKey !== self::FALLBACK_TYPE) {
            $chain[] = $prefix . '_' . self::FALLBACK_TYPE;
        }

        foreach ($chain as $fieldKey) {
            $candidate = $owner->forField($fieldKey);
            if ($candidate === null) {
                continue;
            }

            if (TemplateTokens::isSafeToApply($candidate->value(), $fieldKey)) {
                return $candidate;
            }

            return null;
        }

        return null;
    }
}
