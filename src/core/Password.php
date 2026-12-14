<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

final class Password
{
    /**
     * Hash of a random, discarded password. Checked when no user has the given email,
     * so a login for an unknown email takes as long as one for a real account.
     */
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$ak5CZVRKdzlBTmpoTEpyVg$RJ44fs/TTcVhW3zhPOG6lSagHN8Eeoby/Bfam/ah1GM';

    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 256; ## ? Stops huge inputs from making hashing slow

    /**
     * What's wrong with a new password (in the request's language), or null if it's acceptable:
     * 12 to 256 characters, with at least one number and one symbol (spaces don't count).
     */
    public static function problem(#[\SensitiveParameter] string $password): ?string
    {
        $length = mb_strlen($password);

        return match (true) {
            $length < self::MIN_LENGTH => t('password.too_short', ['min' => self::MIN_LENGTH]),
            $length > self::MAX_LENGTH => t('password.too_long', ['max' => self::MAX_LENGTH]),
            !preg_match('/\d/u', $password) || !preg_match('/[^\p{L}\p{N}\s]/u', $password)
                => t('password.needs_number_and_symbol'),
            default => null,
        };
    }

    /**
     * Attributes for a new-password field, from the same rules as problem(): the browser's limits
     * and what client-side validation (validation.js, data-rule="password") checks and says.
     */
    public static function fieldAttributes(): string
    {
        $tooShort = t('password.too_short', ['min' => self::MIN_LENGTH]);

        return 'minlength="' . self::MIN_LENGTH . '" maxlength="' . self::MAX_LENGTH . '" data-rule="password"'
            . errorMessages([
                'required' => $tooShort,
                'too_short' => $tooShort,
                'too_long' => t('password.too_long', ['max' => self::MAX_LENGTH]),
                'needs_number_and_symbol' => t('password.needs_number_and_symbol'),
            ]);
    }

    public static function hash(#[\SensitiveParameter] string $password): string
    {
        return password_hash($password, self::algorithm());
    }

    /**
     * Checks a password against a stored hash. Pass null when the user doesn't exist:
     * the check still runs (and fails), costing the same time.
     */
    public static function verify(#[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $hash): bool
    {
        $matches = password_verify($password, $hash ?? self::DUMMY_HASH);

        return $hash !== null && $matches;
    }

    /**
     * True when the hash was made with an older algorithm or settings than the current ones.
     */
    public static function needsRehash(#[\SensitiveParameter] string $hash): bool
    {
        return password_needs_rehash($hash, self::algorithm());
    }

    /**
     * Argon2id when PHP is built with it (the official Docker image is), bcrypt otherwise.
     */
    private static function algorithm(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }
}
