<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Ai\IndexNowPort;

defined('ABSPATH') or die;

final class WordPressIndexNow implements IndexNowPort
{
    private const TIMEOUT_SECONDS = 2;

    /**
     * @phpstan-param  array{host:string,key:string,keyLocation:string,urlList:list<string>} $payload
     * @phpstan-return array{status:int,body:string}
     */
    public function submit(string $endpoint, array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return ['status' => 0, 'body' => 'the submission could not be encoded'];
        }

        $scheme = strtolower((string) wp_parse_url(trim($endpoint), PHP_URL_SCHEME));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return ['status' => 0, 'body' => 'the endpoint is not an http(s) address'];
        }

        $response = wp_safe_remote_post(trim($endpoint), [
            'timeout'     => self::TIMEOUT_SECONDS,
            'redirection' => 0,
            'headers'     => ['Content-Type' => 'application/json; charset=utf-8'],
            'body'        => $json,
        ]);
        if (is_wp_error($response)) {
            return ['status' => 0, 'body' => $response->get_error_message()];
        }

        $status = (int) wp_remote_retrieve_response_code($response);

        return $status >= 100 && $status <= 599
            ? ['status' => $status, 'body' => '']
            : ['status' => 0, 'body' => 'the answer carried no HTTP status'];
    }
}
