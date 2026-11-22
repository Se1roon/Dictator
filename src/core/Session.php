<?php

declare(strict_types=1);

final class Session
{
    private const NAME = 'dictator_session';

    /**
     * Starts the session with hardened cookie settings. Safe to call more than once.
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE)
            return;

        ini_set('session.use_strict_mode', '1');  ## ? Reject session ids the server did not create
        ini_set('session.use_only_cookies', '1'); ## ? Never accept the session id from the URL
        ini_set('session.use_trans_sid', '0');

        session_name(self::NAME);
        session_set_cookie_params([
            'lifetime' => 0,                ## ? Until the browser is closed
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,             ## ? Not readable from JavaScript
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    private static function isHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}
