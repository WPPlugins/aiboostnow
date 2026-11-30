<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

use AiBoost\V1\Core\Http\HttpWirePort;
use AiBoost\V1\Core\Http\SelfFetch;

defined('ABSPATH') or die;

final class WordPressHttpWire implements HttpWirePort
{
    public function send(string $url, string $method, float $timeout, string $userAgent, array $headers, ?string $body): array
    {
        $args = [
            'method'      => $method,
            'timeout'     => $timeout,
            'redirection' => 0,
            'httpversion' => '1.1',
            'user-agent'  => $userAgent,
            'headers'     => $headers,
        ];
        if ($body !== null) {
            $args['body'] = $body;
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return [
                'body'     => null,
                'http'     => null,
                'location' => '',
                'headers'  => [],
                'error'    => preg_match('~timed\s*out~i', $response->get_error_message()) === 1 ? SelfFetch::TIMED_OUT : SelfFetch::TRANSPORT_ERROR,
            ];
        }

        $http     = (int) wp_remote_retrieve_response_code($response);
        $lines    = [];
        $location = '';
        foreach (wp_remote_retrieve_headers($response) as $name => $values) {
            foreach ((array) $values as $value) {
                $lines[] = $name . ': ' . trim((string) $value);
                if (strcasecmp((string) $name, 'Location') === 0) {
                    $location = trim((string) $value);
                }
            }
        }

        return [
            'body'     => wp_remote_retrieve_body($response),
            'http'     => $http > 0 ? $http : null,
            'location' => $location,
            'headers'  => $lines,
            'error'    => '',
        ];
    }
}
