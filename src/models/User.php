<?php

declare(strict_types=1);

/**
 * The signed-in user, loaded on every request, so it holds only what the app shows or checks.
 * The password hash is never part of it; see UserCredentials (sign-in only).
 */
final readonly class User
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?DateTimeImmutable $passwordChangedAt = null, ## ? Ends sessions signed in before it (Auth)
    ) {}

    /**
     * Builds a User from a row of the users table.
     */
    public static function fromRow(#[\SensitiveParameter] array $row): self
    {
        return new self(
            id: (int) $row['id'],
            name: $row['name'],
            email: $row['email'],
            passwordChangedAt: ($row['password_changed_at'] ?? null) !== null
                ? new DateTimeImmutable($row['password_changed_at'])
                : null,
        );
    }
}
