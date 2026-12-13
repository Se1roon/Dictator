<?php

declare(strict_types=1);

/**
 * What an account may do. Stored in users.role; checked on the server for every protected route.
 */
enum Role: string
{
    case User = 'user';   ## ? Their own servers, incidents and alert settings
    case Admin = 'admin'; ## ? Also the list of every account and its servers (/admin/users)

    public function label(): string
    {
        return match ($this) {
            self::User => 'User',
            self::Admin => 'Administrator',
        };
    }
}
