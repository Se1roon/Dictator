<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/helpers.php';

/**
 * What an account may do. Stored in users.role; checked on the server for every protected route.
 */
enum Role: string
{
    case User = 'user';   ## ? Their own servers, incidents and alert settings
    case Admin = 'admin'; ## ? Also the list of every account and its servers (/admin/users)

    /**
     * "User" / "Administrator", in the request's language.
     */
    public function label(): string
    {
        return t('roles.' . $this->value);
    }
}
