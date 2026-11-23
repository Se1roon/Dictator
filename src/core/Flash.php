<?php

declare(strict_types=1);

/**
 * One-time messages that survive a redirect, e.g. "Account created" after registering.
 */
final class Flash
{
    private const SESSION_KEY = '_flash';

    public static function set(string $type, string $message): void
    {
        $_SESSION[self::SESSION_KEY][$type] = $message;
    }

    /**
     * Returns the message and removes it, so it is shown only once.
     */
    public static function pull(string $type): ?string
    {
        $message = $_SESSION[self::SESSION_KEY][$type] ?? null;
        unset($_SESSION[self::SESSION_KEY][$type]);

        return is_string($message) ? $message : null;
    }

    /**
     * Data for the next page, e.g. a form's errors and values after redirecting back to it.
     */
    public static function setData(string $key, array $data): void
    {
        $_SESSION[self::SESSION_KEY . '_data'][$key] = $data;
    }

    /**
     * Returns the data and removes it; null when nothing was stored.
     */
    public static function pullData(string $key): ?array
    {
        $data = $_SESSION[self::SESSION_KEY . '_data'][$key] ?? null;
        unset($_SESSION[self::SESSION_KEY . '_data'][$key]);

        return is_array($data) ? $data : null;
    }
}
