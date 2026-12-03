<?php

declare(strict_types=1);

final readonly class User
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        #[\SensitiveParameter] public string $passwordHash,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public ?DateTimeImmutable $lastLoginAt,
        public ?DateTimeImmutable $passwordChangedAt = null,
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
            passwordHash: $row['password_hash'],
            createdAt: new DateTimeImmutable($row['created_at']),
            updatedAt: new DateTimeImmutable($row['updated_at']),
            lastLoginAt: $row['last_login_at'] !== null
                ? new DateTimeImmutable($row['last_login_at'])
                : null,
            passwordChangedAt: ($row['password_changed_at'] ?? null) !== null
                ? new DateTimeImmutable($row['password_changed_at'])
                : null,
        );
    }
}
