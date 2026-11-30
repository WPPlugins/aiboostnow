<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Extensions\ExtensionSuggestions;

defined('ABSPATH') or die;

final class HealthRow
{
    public const OFF_WHOLE = 'COM_AIBOOST_HEALTH_SWITCHED_OFF';

    public const OFF_PART = 'COM_AIBOOST_HEALTH_PART_SWITCHED_OFF';

    public const OFF_MASTER = 'COM_AIBOOST_HEALTH_SILENCED_BY_MASTER';

    private bool $wholeOff = false;

    /**
     * @param string                $id       stable machine id — the settings screen a
     * @param array<string,string>  $params   values the message key interpolates
     * @param string                $evidence a fragment of the ARTEFACT, quoted back
     * @param string                $url      the address that was read, for the owner
     * @param string                $writersKey THE EITHER-OR SENTENCE — see below
     */
    public function __construct(
        public readonly string $id,
        public readonly Verdict $verdict,
        public readonly string $titleKey,
        public readonly string $messageKey,
        public readonly array $params = [],
        public readonly string $evidence = '',
        public readonly string $url = '',
        public readonly string $writersKey = '',
        public readonly array $links = [],
        public readonly array $listKeys = []
    ) {
    }

    public function readAsSwitchedOff(): self
    {
        $row           = clone $this;
        $row->wholeOff = true;

        return $row;
    }

    /** @phpstan-param list<array{labelKey:string,href:string}> $links */
    public function withLinks(array $links): self
    {
        return $this->keeping(new self(
            $this->id,
            $this->verdict,
            $this->titleKey,
            $this->messageKey,
            $this->params,
            $this->evidence,
            $this->url,
            $this->writersKey,
            $links,
            $this->listKeys
        ));
    }

    public function isWholeGroupOff(): bool
    {
        return $this->wholeOff
            || $this->messageKey === self::OFF_WHOLE
            || \in_array($this->messageKey, ExtensionSuggestions::messageKeys(), true);
    }

    /**
     * @param array<string,string> $params
     */
    public function saying(string $writersKey, array $params = [], ?Verdict $verdict = null): self
    {
        return $this->keeping(new self(
            $this->id,
            $verdict ?? $this->verdict,
            $this->titleKey,
            $this->messageKey,
            $params === [] ? $this->params : array_merge($this->params, $params),
            $this->evidence,
            $this->url,
            $writersKey,
            $this->links,
            $this->listKeys
        ));
    }

    private function keeping(self $row): self
    {
        $row->wholeOff = $this->wholeOff;

        return $row;
    }

    /**
     * @phpstan-param array<string,string> $params
     */
    public function reSaid(string $messageKey, array $params, Verdict $verdict, string $evidence): self
    {
        return new self(
            $this->id,
            $verdict,
            $this->titleKey,
            $messageKey,
            $params,
            $evidence,
            $this->url,
            '',
            $this->links,
            $this->listKeys
        );
    }

    /**
     * @return array<string,mixed> the wire shape the SPA renders
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'verdict'    => $this->verdict->value,
            'verdictKey' => $this->verdict->isOff() && !$this->isWholeGroupOff()
                ? 'COM_AIBOOST_HEALTH_VERDICT_PART_OFF'
                : $this->verdict->labelKey(),
            'titleKey'   => $this->titleKey,
            'messageKey' => $this->messageKey,
            'params'     => $this->params,
            'evidence'   => $this->evidence,
            'url'        => $this->url,
            'writersKey' => $this->writersKey,
            'links'      => $this->links,
            'listKeys'   => $this->listKeys,
        ];
    }
}
