<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Admin\SettingsWriter;
use AiBoost\V1\Core\Settings\SettingsDefaults;
use AiBoost\V1\Core\Settings\SettingsUnreadableException;
use AiBoost\V1\Core\Sitemap\SitemapChoice;
use AiBoost\V1\Core\Sitemap\SitemapSettings;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;

defined('ABSPATH') or die;

final class PagesSitemap implements TaskHandler
{
    public function __construct(private readonly PagesTable $table)
    {
    }

    public function answer(TaskRequest $request): array
    {
        $table  = $this->table;
        $kind   = $request->fields->word('kind');
        $id     = $request->fields->int('id');
        $choice = $request->fields->word('choice');

        if (!SitemapChoice::isState($choice)) {
            return ['ok' => false, 'reason' => 'bad-choice'];
        }

        try {
            $asRead = $table->store->readForUpdate();
        } catch (SettingsUnreadableException $e) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $sitemapSettings = new SitemapSettings((new SettingsDefaults())->apply($asRead->settings()));
        if (!$sitemapSettings->carriesChoice($kind, $id)) {
            return ['ok' => false, 'reason' => 'not-writable'];
        }

        if (!$table->isEnumerated($asRead->settings(), $kind, $id)) {
            return ['ok' => false, 'reason' => 'unknown-row'];
        }

        $excludeKey = $sitemapSettings->exclusionKeyFor($kind);
        $includeKey = $sitemapSettings->inclusionKeyFor($kind);

        [$excluded, $included] = $sitemapSettings->listsAfterChoice($kind, $id, $choice);

        $written = (new SettingsWriter($table->write))->save(
            $asRead,
            [
                $excludeKey => $excluded === [] ? [''] : array_map('strval', $excluded),
                $includeKey => $included === [] ? [''] : array_map('strval', $included),
            ],
            [$excludeKey, $includeKey]
        );

        if (\count($written) !== 2) {
            return ['ok' => false, 'reason' => 'write-failed'];
        }

        $reRead = $table->store->read();
        if ($reRead->isUnreadable()) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        return ['ok' => true, 'row' => $table->rowAfterWrite($reRead->settings(), $kind, $id)];
    }
}
