<?php

declare(strict_types=1);

final class Csrf
{
    public const FIELD_NAME = '_csrf';

    private const SESSION_KEY = '_csrf_token';

    /**
     * Returns the session's CSRF token, creating it if needed. Requires an active session.
     */
    public static function token(): string
    {
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY]))
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Hidden input to put inside every POST form.
     */
    public static function field(): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            self::FIELD_NAME,
            htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8'),
        );
    }

    /**
     * Discards the current token; the next token() call creates a new one.
     */
    public static function reset(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    public static function isValid(#[\SensitiveParameter] mixed $token): bool
    {
        $expected = $_SESSION[self::SESSION_KEY] ?? null;

        return is_string($token)
            && is_string($expected)
            && hash_equals($expected, $token); ## ? Constant-time comparison
    }
}
