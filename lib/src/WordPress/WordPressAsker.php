<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Sitemap\SitemapItem;
use AiBoost\V1\Core\Task\AskerPort;
use AiBoost\V1\Core\Task\Right;

defined('ABSPATH') or die;

final class WordPressAsker implements AskerPort
{
    public const MANAGE = 'manage_options';

    public const CODE = 'unfiltered_html';

    public const EDIT_BY_KIND = [
        SitemapItem::KIND_ARTICLE  => 'edit_post',
        SitemapItem::KIND_MENU     => 'edit_post',
        SitemapItem::KIND_CATEGORY => 'edit_term',
        SitemapItem::KIND_TAG      => 'edit_term',
    ];

    public function id(): int
    {
        return get_current_user_id();
    }

    public function name(): string
    {
        return $this->id() === 0 ? '' : (string) wp_get_current_user()->display_name;
    }

    public function may(Right $right): bool
    {
        return match ($right) {
            Right::Manage, Right::SuperUser => current_user_can(self::MANAGE),
            Right::Code                     => current_user_can(self::MANAGE) && current_user_can(self::CODE),
        };
    }

    public function mayEdit(string $kind, int $id): bool
    {
        $capability = self::EDIT_BY_KIND[$kind] ?? null;

        return $capability !== null && $id > 0 && current_user_can($capability, $id);
    }
}
