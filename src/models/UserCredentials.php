<?php

declare(strict_types=1);

require_once __DIR__ . '/User.php';

/**
 * A user together with their password hash. Only signing in needs the hash, so only
 * UserRepository::findCredentialsByEmail() loads it; everything else works with a plain User.
 */
final readonly class UserCredentials
{
    public function __construct(
        public User $user,
        #[\SensitiveParameter] public string $passwordHash,
    ) {}
}
