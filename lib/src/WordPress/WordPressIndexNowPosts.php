<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Ai\IndexNow;
use AiBoost\V1\Core\Ai\IndexNowArticles;
use AiBoost\V1\Core\Ai\IndexNowPort;
use AiBoost\V1\Core\Log\LogPolicy;

defined('ABSPATH') or die;

final class WordPressIndexNowPosts
{
    private const NEVER_ANNOUNCED = ['attachment'];

    private ?WordPressAiFiles $files = null;

    private ?IndexNowArticles $articles = null;

    public function __construct(private readonly WordPressContainer $container, private readonly IndexNowPort $http)
    {
    }

    public function hook(): void
    {
        add_action('pre_post_update', function (mixed $id, mixed $data = []): void {
            $this->before((int) $id, \is_array($data) ? (string) ($data['post_type'] ?? '') : '');
        }, 10, 2);
        add_action('before_delete_post', function (mixed $id, mixed $post = null): void {
            $this->before((int) $id, self::typeOf($post));
        }, 10, 2);
        add_action('wp_after_insert_post', function (mixed $id, mixed $post = null): void {
            $this->after((int) $id, self::typeOf($post));
        }, 10, 2);
        add_action('deleted_post', function (mixed $id, mixed $post = null): void {
            $this->after((int) $id, self::typeOf($post));
        }, 10, 2);
    }

    public function before(int $id, string $type): void
    {
        try {
            if (self::announces($type)) {
                $this->articles()?->before([$id]);
            }
        } catch (\Throwable) {
        }
    }

    public function after(int $id, string $type): void
    {
        try {
            $articles = self::announces($type) ? $this->articles() : null;
            $ai       = $this->files()->ai();
            if ($articles === null || $ai === null) {
                return;
            }
            $payload = $ai->indexNowPayload($articles->after([$id]));
            if ($payload === null) {
                return;
            }

            $result = $this->http->submit(IndexNow::ENDPOINT, $payload);
            if (LogPolicy::enabled($this->container->settings()->settings())) {
                $this->container->errorLog()->write(IndexNow::logEntry($result, $payload['urlList']));
            }
        } catch (\Throwable) {
        }
    }

    private function articles(): ?IndexNowArticles
    {
        $ai = $this->files()->ai();
        if ($ai === null || !$ai->indexNowAutoSubmits()) {
            return null;
        }

        return $this->articles ??= new IndexNowArticles($ai);
    }

    private function files(): WordPressAiFiles
    {
        return $this->files ??= new WordPressAiFiles($this->container);
    }

    private static function announces(string $type): bool
    {
        return $type !== '' && !\in_array($type, self::NEVER_ANNOUNCED, true) && is_post_type_viewable($type);
    }

    private static function typeOf(mixed $post): string
    {
        return \is_object($post) && isset($post->post_type) ? (string) $post->post_type : '';
    }
}
