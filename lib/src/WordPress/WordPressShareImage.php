<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Box2\ImagePath;
use AiBoost\V1\Core\Cms\ShareImage;
use AiBoost\V1\Core\Cms\ShareImagePort;

defined('ABSPATH') or die;

final class WordPressShareImage implements ShareImagePort
{
    private const SHAREABLE = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG  => 'image/png',
        IMAGETYPE_GIF  => 'image/gif',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    public function resolve(string $normalisedPath): ?ShareImage
    {
        $path = trim($normalisedPath);
        if ($path === '') {
            return null;
        }

        $home = home_url('/');
        $url  = ImagePath::isAbsoluteUrl($path) ? $path : rtrim($home, '/') . '/' . ltrim($path, '/');
        if (!self::sameHost($home, $url)) {
            return new ShareImage(url: $url, verified: false);
        }

        $attachment = attachment_url_to_postid($url);
        if ($attachment > 0) {
            return self::fromTheMediaLibrary($attachment, $url);
        }

        $file = self::diskPath($home, $url);
        if ($file === '') {
            return null;
        }
        [$width, $height, $mime] = self::measure($file);

        return $mime === '' ? null : new ShareImage(url: $url, width: $width, height: $height, mimeType: $mime);
    }

    private static function fromTheMediaLibrary(int $attachment, string $url): ?ShareImage
    {
        $mime = (string) get_post_mime_type($attachment);
        if (!\in_array($mime, self::SHAREABLE, true)) {
            return null;
        }
        $meta = wp_get_attachment_metadata($attachment);

        return new ShareImage(
            url:      $url,
            width:    \is_array($meta) ? max(0, (int) $meta['width']) : 0,
            height:   \is_array($meta) ? max(0, (int) $meta['height']) : 0,
            mimeType: $mime,
        );
    }

    private static function sameHost(string $home, string $url): bool
    {
        $homeHost = self::hostOf($home);

        return $homeHost !== '' && $homeHost === self::hostOf($url);
    }

    private static function hostOf(string $url): string
    {
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private static function diskPath(string $home, string $url): string
    {
        $homePath = trim((string) wp_parse_url($home, PHP_URL_PATH), '/');
        $urlPath  = ltrim(rawurldecode((string) wp_parse_url($url, PHP_URL_PATH)), '/');
        if ($homePath !== '') {
            if (!str_starts_with($urlPath, $homePath . '/')) {
                return '';
            }
            $urlPath = substr($urlPath, \strlen($homePath) + 1);
        }

        $root = realpath(WordPressSiteFiles::siteRoot());
        $file = $root === false ? false : realpath($root . '/' . $urlPath);
        if ($root === false || $file === false || !is_file($file) || !is_readable($file)) {
            return '';
        }

        return str_starts_with(str_replace('\\', '/', $file), rtrim(str_replace('\\', '/', $root), '/') . '/') ? $file : '';
    }

    /** @phpstan-return array{0:int,1:int,2:string} */
    private static function measure(string $file): array
    {
        $info = @getimagesize($file);
        if (!\is_array($info)) {
            return [0, 0, ''];
        }

        return [max(0, (int) $info[0]), max(0, (int) $info[1]), self::SHAREABLE[(int) $info[2]] ?? ''];
    }
}
