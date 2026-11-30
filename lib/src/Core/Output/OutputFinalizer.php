<?php

/**
 * @package     AiBoost\V1\Lib
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Output;

use AiBoost\V1\Core\Cms\ApplicationPort;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class OutputFinalizer
{
    private static bool $finalized = false;

    /** @phpstan-param (\Closure(list<array{0:string,1:bool}>):string)|null $write */
    public function __construct(
        private readonly HeadBlock $head,
        private readonly BodyBlock $body,
        private readonly TextProviderPort $text,
        private readonly ?\Closure $write = null
    ) {
    }

    public function finalize(ApplicationPort $app): void
    {
        if (self::$finalized) {
            return;
        }
        self::$finalized = true;

        if (!$app->isSite()) {
            return;
        }

        $html = $app->getBody();
        if ($html === '') {
            return;
        }

        $changed = false;

        $html = $this->spliceHead($html, $changed);
        $html = $this->spliceBodyRegions($html, $changed);

        if ($changed) {
            $app->setBody($html);
        }
    }

    private function spliceHead(string $html, bool &$changed): string
    {
        $block = $this->write === null ? $this->head->render($this->text) : ($this->write)($this->head->renderParts($this->text));
        if ($block === '') {
            return $html;
        }
        if (!preg_match('/<\/head\s*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return $html;
        }

        $closeTag = $m[0][0];
        $offset   = (int) $m[0][1];
        $changed  = true;

        return substr($html, 0, $offset)
            . $block . "\n"
            . $closeTag
            . substr($html, $offset + strlen($closeTag));
    }

    private function spliceBodyRegions(string $html, bool &$changed): string
    {
        $bodyBlock = $this->write === null ? $this->body->renderBody($this->text) : ($this->write)($this->body->renderBodyParts($this->text));
        if ($bodyBlock !== '' && preg_match('/<body\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            $insertAt = (int) $m[0][1] + strlen($m[0][0]);
            $html     = substr($html, 0, $insertAt) . "\n" . $bodyBlock . substr($html, $insertAt);
            $changed  = true;
        }

        $footerBlock = $this->write === null ? $this->body->renderFooter($this->text) : ($this->write)($this->body->renderFooterParts($this->text));
        if ($footerBlock !== '' && preg_match('/<\/body\s*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            $closeTag = $m[0][0];
            $offset   = (int) $m[0][1];
            $html     = substr($html, 0, $offset)
                . $footerBlock . "\n"
                . $closeTag
                . substr($html, $offset + strlen($closeTag));
            $changed = true;
        }

        return $html;
    }
}
