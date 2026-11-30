<?php

/**
 * @package     AiBoost\V1\Core\Ai
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Ai;

defined('ABSPATH') or die;

final class IndexNowArticles
{
    /** @var array<int,list<string>> */
    private array $before = [];

    public function __construct(private readonly AiFiles $ai)
    {
    }

    /** @phpstan-param list<int> $ids */
    public function before(array $ids): void
    {
        foreach ($ids as $id) {
            if ($id > 0) {
                $this->before[$id] = $this->ai->indexNowAddressesOf($id);
            }
        }
    }

    /** @phpstan-param list<int> $ids @phpstan-return list<string> */
    public function after(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            if ($id <= 0) {
                continue;
            }
            $now  = $this->ai->indexNowAddressesOf($id);
            $gone = array_diff($this->before[$id] ?? [], $now);
            foreach ([...$now, ...$gone] as $url) {
                if (!\in_array($url, $out, true)) {
                    $out[] = $url;
                }
            }
            unset($this->before[$id]);
        }

        return $out;
    }
}
