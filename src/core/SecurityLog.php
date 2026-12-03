<?php

declare(strict_types=1);

/**
 * Audit trail of security events (sign-ins), written to the PHP log next to errors
 * (docker compose logs php). One line per event, e.g.:
 *
 *   security: login_failed {"time":"2026-12-03T14:02:11Z","reason":"wrong_password","email":"jan@example.com","ip":"172.18.0.1","user_id":1}
 *
 * The time is part of the entry because PHP-FPM writes these lines without a date of its own.
 * The context is JSON-encoded, so input with line breaks or control characters can't fake extra
 * log lines. Never put passwords, hashes or tokens into the context.
 */
final class SecurityLog
{
    private const MAX_VALUE_LENGTH = 254; ## ? Longest valid email; longer input is cut

    /**
     * @param array<string, string|int|bool|null> $context
     */
    public static function event(string $event, array $context = []): void
    {
        foreach ($context as $key => $value)
            if (is_string($value) && strlen($value) > self::MAX_VALUE_LENGTH)
                $context[$key] = substr($value, 0, self::MAX_VALUE_LENGTH) . '…';

        $json = json_encode(
            ['time' => gmdate('Y-m-d\TH:i:s\Z')] + $context,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        );

        error_log('security: ' . $event . ' ' . $json);
    }
}
