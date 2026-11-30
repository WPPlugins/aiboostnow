<?php

/**
 * @package     AiBoost\V1\Core\Cms
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Cms;

use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerValue;

defined('ABSPATH') or die;

interface DocumentPort
{
    public function isHtml(): bool;

    public function title(): string;

    public function pageTitleOnly(): string;

    public function setTitle(OwnerValue $title): void;

    /**
     * @param string $metaName the tag's `name` attribute — an HTML identifier
     */
    public function metaData(string $metaName): string;

    /**
     * @param string                $metaName the tag's `name` attribute
     * @param OwnerValue|DataValue  $value    prose descends from a field; a
     */
    public function setMetaData(string $metaName, OwnerValue|DataValue $value): void;

    public function addCanonicalLink(DataValue $url): void;

    public function addAlternateLink(DataValue $hreflang, DataValue $href): void;

    public function otherLanguageLinks(): int;

    public function dropOtherLanguageLinks(): void;

    public function siteName(): string;
}
