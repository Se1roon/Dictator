<?php

declare(strict_types=1);

require_once __DIR__ . '/Session.php';
require_once dirname(__DIR__) . '/repositories/RememberTokenRepository.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';

/**
 * "Keep me signed in": a long-lived cookie that signs the user back in when their session has ended.
 *
 * Cookie value is "selector:validator". Each token works once: using it replaces it with a new one,
 * so a stolen cookie stops working as soon as the real user comes back (and vice versa).
 */
final class RememberMe
{
    private const COOKIE_NAME = 'dictator_remember';
    private const LIFETIME_DAYS = 30;

    private const SELECTOR_BYTES = 12;  ## ? 24 hex characters
    private const VALIDATOR_BYTES = 32; ## ? 64 hex characters

    public static function issue(User $user): void
    {
        $tokens = RememberTokenRepository::getInstance();
        $tokens->deleteExpired();

        $selector = bin2hex(random_bytes(self::SELECTOR_BYTES));
        $validator = bin2hex(random_bytes(self::VALIDATOR_BYTES));
        $expiresAt = new DateTimeImmutable('+' . self::LIFETIME_DAYS . ' days');

        $tokens->create($user->id, $selector, self::hashValidator($validator), $expiresAt);
        self::setCookie($selector . ':' . $validator, $expiresAt->getTimestamp());
    }

    /**
     * The user the cookie belongs to, or null. A valid token is used up; the caller should issue a new one.
     */
    public static function consume(): ?User
    {
        $parts = self::readCookie();

        if ($parts === null)
            return null;

        [$selector, $validator] = $parts;

        $tokens = RememberTokenRepository::getInstance();
        $token = $tokens->findValidBySelector($selector);

        if ($token !== null)
            $tokens->deleteBySelector($selector);

        if ($token === null || !hash_equals($token->validatorHash, self::hashValidator($validator))) {
            self::clearCookie();
            return null;
        }

        $user = UserRepository::getInstance()->findById($token->userId);

        if ($user === null)
            self::clearCookie();

        return $user;
    }

    /**
     * Signs this browser out for good: deletes its token and cookie.
     */
    public static function forget(): void
    {
        $parts = self::readCookie();

        if ($parts !== null)
            RememberTokenRepository::getInstance()->deleteBySelector($parts[0]);

        if (isset($_COOKIE[self::COOKIE_NAME]))
            self::clearCookie();
    }

    /**
     * @return array{0: string, 1: string}|null selector and validator, or null if missing or malformed
     */
    private static function readCookie(): ?array
    {
        $value = $_COOKIE[self::COOKIE_NAME] ?? null;

        if (!is_string($value))
            return null;

        $parts = explode(':', $value);

        $isWellFormed = count($parts) === 2
            && strlen($parts[0]) === self::SELECTOR_BYTES * 2
            && strlen($parts[1]) === self::VALIDATOR_BYTES * 2
            && ctype_xdigit($parts[0])
            && ctype_xdigit($parts[1]);

        if (!$isWellFormed) {
            self::clearCookie();
            return null;
        }

        return [$parts[0], $parts[1]];
    }

    private static function hashValidator(#[\SensitiveParameter] string $validator): string
    {
        return hash('sha256', $validator); ## ? Validator is random, so a fast hash is enough
    }

    private static function setCookie(#[\SensitiveParameter] string $value, int $expires): void
    {
        setcookie(self::COOKIE_NAME, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => Session::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $value;
    }

    private static function clearCookie(): void
    {
        setcookie(self::COOKIE_NAME, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => Session::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[self::COOKIE_NAME]);
    }
}
