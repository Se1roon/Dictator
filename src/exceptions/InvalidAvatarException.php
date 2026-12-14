<?php

declare(strict_types=1);

/**
 * An uploaded picture that can't become an avatar. $reason names the message shown to the user
 * (account.avatar.errors.<reason>): missing, upload_failed, empty, too_large, type, extension, dimensions.
 */
final class InvalidAvatarException extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Avatar rejected: ' . $reason);
    }
}
