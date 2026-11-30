<?php

/**
 * @package     AiBoost\V1\Core\Log
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Log;

defined('ABSPATH') or die;

final class SecretScrubber
{
    public const REDACTED = '[REDACTED]';

    private const SECRET_WORDS = [
        'key', 'keys', 'secret', 'secrets', 'token', 'tokens', 'password', 'passwords', 'passwd', 'pwd', 'pass',
        'auth', 'credential', 'licence', 'licences', 'license', 'licenses', 'bearer', 'salt', 'salts', 'dsn',
        'signature', 'signatures', 'session', 'sessions',
        'apikey', 'secretkey', 'privatekey', 'accesskey', 'licencekey', 'licensekey', 'passphrase', 'oauth',
        'accesstoken', 'authtoken', 'refreshtoken', 'sessionid', 'sessid',
    ];

    private const WORD_BOUNDARY =
        '/[^A-Za-z0-9]+|(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])|(?<=[A-Za-z])(?=[0-9])|(?<=[0-9])(?=[A-Za-z])/';

    private const SECRET_VALUE_PATTERNS = [
        '/\b(sk|pk|rk)_(live|test)_[A-Za-z0-9]{8,}/',
        '/\bgh[pousr]_[A-Za-z0-9]{16,}/',
        '/\bxox[abposr]-[A-Za-z0-9-]{10,}/',
        '/\bAKIA[0-9A-Z]{12,}/',
        '/\bAIza[0-9A-Za-z_\-]{20,}/',
        '/\bya29\.[0-9A-Za-z_\-]{10,}/',
        '/\beyJ[A-Za-z0-9_\-]{10,}\.[A-Za-z0-9_\-]{10,}/',
        '/\b(Bearer|Basic)\s+[A-Za-z0-9+\/=_\-]{16,}/i',
        '/(?<![A-Za-z0-9_])([A-Za-z0-9_]*(key|secret|token|password|passwd|pwd|auth|credential))'
            . '[\'"]?\s*[:=]>?\s*[\'"][^\'"]{8,}[\'"]/i',
        '/(?<![A-Za-z0-9_\-])[A-Za-z0-9_\-]*(key|secret|token|password|passwd|pwd|auth|credential)\s*=\s*\K[^\s&\'"<>]{8,}/i',
    ];

    /**
     * @param  array<mixed,mixed> $data
     * @return array<mixed,mixed>
     */
    public static function scrub(array $data): array
    {
        $out = [];
        foreach ($data as $name => $value) {
            if (\is_string($name) && self::nameLooksSecret($name)) {
                $out[$name] = self::REDACTED;
                continue;
            }

            if (\is_array($value)) {
                $out[$name] = self::scrub($value);
                continue;
            }

            $out[$name] = \is_string($value) ? self::redactSecretsIn($value) : $value;
        }

        return $out;
    }

    private static function nameLooksSecret(string $name): bool
    {
        foreach (preg_split(self::WORD_BOUNDARY, $name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (\in_array(strtolower($word), self::SECRET_WORDS, true)) {
                return true;
            }
        }

        return false;
    }

    public static function redactSecretsIn(string $value): string
    {
        foreach (self::SECRET_VALUE_PATTERNS as $pattern) {
            $value = preg_replace($pattern, self::REDACTED, $value) ?? $value;
        }

        return $value;
    }
}
