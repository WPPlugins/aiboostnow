<?php

/**
 * @package     AiBoost\V1\Core\Task\Handlers
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Task\Handlers;

use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Manifest\Registry;
use AiBoost\V1\Core\Settings\SettingsRead;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Task\TaskHandler;
use AiBoost\V1\Core\Task\TaskRequest;
use AiBoost\V1\Core\Transfer\BackupSections;
use AiBoost\V1\Core\Transfer\ConfigFile;
use AiBoost\V1\Core\Transfer\TransferSite;

defined('ABSPATH') or die;

final class TransferExport implements TaskHandler
{
    public function __construct(
        private readonly SettingsStore $store,
        private readonly ExtensionSlots $groups,
        private readonly ExtensionSlots $extensions,
        private readonly string $version,
        private readonly TransferSite $site
    ) {
    }

    public function answer(TaskRequest $request): array
    {
        $read = $this->store->readMigratedWithoutDefaults();
        if ($read->state() === SettingsRead::UNREADABLE) {
            return ['ok' => false, 'reason' => 'unreadable'];
        }

        $now = $request->now();

        return [
            'ok'       => true,
            'file'     => ConfigFile::build(
                $read->settings(),
                $now->format(\DateTimeInterface::ATOM),
                $this->version,
                BackupSections::ofGroups($this->groups),
                BackupSections::of($this->extensions),
                $this->site->cms,
                $this->picks($read->settings())
            ),
            'filename' => 'aiboost-settings-' . $now->format('Y-m-d') . '.json',
        ];
    }

    /**
     * @phpstan-param array<string,mixed> $stored
     * @phpstan-return array<string,array<string,string>> picker key => id => slug, so a site on the other CMS can find each item
     */
    private function picks(array $stored): array
    {
        $picks = [];
        foreach (Registry::all() as $field) {
            if ($field->type !== 'picker') {
                continue;
            }
            $ids   = array_values(array_filter(array_map('intval', explode(',', (string) ($stored[$field->key] ?? ''))), static fn (int $id): bool => $id > 0));
            $slugs = $ids === [] ? [] : $this->site->items->slugs($field->picks, $ids);
            foreach ($slugs as $id => $slug) {
                if ($slug !== '') {
                    $picks[$field->key][(string) $id] = $slug;
                }
            }
        }

        return $picks;
    }
}
