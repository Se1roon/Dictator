<?php

declare(strict_types=1);

require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/RememberMe.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';

/**
 * Who is signed in. Only the user id is kept in the session; the user is loaded from the database.
 */
final class Auth
{
    private const SESSION_KEY = '_user_id';

    private static ?User $user = null;

    public static function login(User $user, bool $remember = false): void
    {
        session_regenerate_id(true); ## ? New session id, so an id known before login is useless (session fixation)
        Csrf::reset();               ## ? New CSRF token for the signed-in session

        $_SESSION[self::SESSION_KEY] = $user->id;
        self::$user = $user;

        if ($remember)
            RememberMe::issue($user);
    }

    public static function logout(): void
    {
        RememberMe::forget();

        $_SESSION = [];
        session_regenerate_id(true); ## ? Old session is deleted on the server
        self::$user = null;
    }

    /**
     * The signed-in user, or null. Signs out a session whose user no longer exists.
     * Without a session, a "Keep me signed in" cookie signs the user back in.
     */
    public static function user(): ?User
    {
        if (self::$user !== null)
            return self::$user;

        $id = $_SESSION[self::SESSION_KEY] ?? null;

        if (!is_int($id))
            return self::loginFromRememberCookie();

        $user = (new UserRepository())->findById($id);

        if ($user === null) {
            self::logout();
            return null;
        }

        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    private static function loginFromRememberCookie(): ?User
    {
        $user = RememberMe::consume();

        if ($user !== null)
            self::login($user, remember: true); ## ? Issues a fresh token to replace the used one

        return $user;
    }
}
