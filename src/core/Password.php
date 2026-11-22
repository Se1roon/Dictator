<?php

declare(strict_types=1);

final class Password
{
    /**
     * Hash of a random, discarded password. Checked when no user has the given email,
     * so a login for an unknown email takes as long as one for a real account.
     */
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$ak5CZVRKdzlBTmpoTEpyVg$RJ44fs/TTcVhW3zhPOG6lSagHN8Eeoby/Bfam/ah1GM';

    public static function hash(string $password): string
    {
        return password_hash($password, self::algorithm());
    }

    /**
     * Checks a password against a stored hash. Pass null when the user doesn't exist:
     * the check still runs (and fails), costing the same time.
     */
    public static function verify(string $password, ?string $hash): bool
    {
        $matches = password_verify($password, $hash ?? self::DUMMY_HASH);

        return $hash !== null && $matches;
    }

    /**
     * True when the hash was made with an older algorithm or settings than the current ones.
     */
    public static function needsRehash(string $hash): bool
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
