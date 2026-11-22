<?php

declare(strict_types=1);

final class Password
{
    public static function hash(string $password): string
    {
        return password_hash($password, self::algorithm());
    }

    /**
     * Argon2id when PHP is built with it (the official Docker image is), bcrypt otherwise.
     */
    private static function algorithm(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }
}
