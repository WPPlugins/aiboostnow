<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Ai\AiCopiesPort;
use AiBoost\V1\Core\Ai\LlmsBusinessSectionsPort;
use AiBoost\V1\Core\Ai\AiFiles;
use AiBoost\V1\Core\Ai\AiRequest;
use AiBoost\V1\Core\Ai\AiSettings;
use AiBoost\V1\Core\Ai\MarkdownSelectors;
use AiBoost\V1\Core\Box0\AdvancedSeoPort;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Text\SiteOwnerText;

defined('ABSPATH') or die;

final class WordPressAiFiles
{
    private const KEY_FILE_SHAPE = '#^/[A-Za-z0-9\-]{8,128}\.txt$#';

    private ?AiFiles $ai = null;

    public function __construct(private readonly WordPressContainer $container)
    {
    }

    public function answer(string $path, WordPressServedFileResponder $responder): bool
    {
        $shape   = AiRequest::fromPath($path);
        $claimed = $shape->isAnsweredIn($this->container->extensions());
        if (!$shape->isAiFile() && !$claimed && preg_match(self::KEY_FILE_SHAPE, $path) !== 1) {
            return false;
        }
        if ($shape->kind === AiRequest::LLMS && $this->container->siteFiles()->exists(AiRequest::FILE_LLMS)) {
            return false;
        }

        $ai = $this->ai();
        if ($ai === null) {
            return false;
        }
        $request  = $claimed ? $shape : AiRequest::fromPath($path, '', $ai->indexNowKey());
        $document = $request->isAiFile() || $claimed ? $ai->document($request) : null;
        if ($document === null) {
            return false;
        }

        $fill = null;
        if ($claimed) {
            if (WordPressServedFileResponder::canFinishEarly()) {
                $fill = static function () use ($ai): void {
                    $ai->fillPageCopies();
                };
            } else {
                $document = self::filledFirst($ai, $request, $document);
            }
        }

        $responder->send($document['body'], $document['type'], $request->kind === AiRequest::KEY_FILE, $fill);

        return true;
    }

    public static function markdownSelectors(): MarkdownSelectors
    {
        return new MarkdownSelectors([], [], ['comments', 'respond'], ['wp-block-comments', 'comments-area', 'comment-respond']);
    }

    /**
     * @phpstan-param  array{body:string,type:string} $served
     * @phpstan-return array{body:string,type:string}
     */
    private static function filledFirst(AiFiles $ai, AiRequest $request, array $served): array
    {
        $ai->fillPageCopies();

        return $ai->document($request) ?? $served;
    }

    public function ai(): ?AiFiles
    {
        if ($this->ai !== null) {
            return $this->ai;
        }
        $settings = $this->container->liveSettings();
        if ($settings === null) {
            return null;
        }

        $extensions = $this->container->extensions();
        $sitemap    = ($this->container->dockHost()[Sitemap::class] ?? null)?->__invoke();

        return $this->ai = new AiFiles(
            new AiSettings($settings, array_values($extensions->ports(AdvancedSeoPort::class))),
            $sitemap instanceof Sitemap ? $sitemap : null,
            new SiteOwnerText($settings),
            $this->container->text(),
            html_entity_decode((string) get_option('blogname', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            $this->container->siteFiles()->baseUrl(),
            array_values($extensions->ports(AiCopiesPort::class)),
            self::markdownSelectors(),
            array_values($extensions->ports(LlmsBusinessSectionsPort::class)),
        );
    }
}
