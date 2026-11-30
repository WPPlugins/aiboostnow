<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

defined('ABSPATH') or die;

interface PageWriterTree
{
    /** @phpstan-return array<string,array{group:string,find:\Closure(string):list<array{0:string,1:string}>}> a family the tree writes on a page => the Site Health group it contests, and how to find its elements in the page's live tags */
    public function pageWriters(): array;
}
