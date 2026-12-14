<?php

declare(strict_types=1);

require_once __DIR__ . '/Role.php';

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
        public Role $role = Role::User,                      ## ? Read from the database on every request
        public string $locale = 'en',                        ## ? Language of the interface and of emails
        public ?string $avatar = null,                       ## ? File name of the profile picture (AvatarStorage)
        public ?DateTimeImmutable $createdAt = null,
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
            role: Role::from($row['role'] ?? Role::User->value),
            locale: $row['locale'] ?? 'en',
            avatar: $row['avatar'] ?? null,
            createdAt: ($row['created_at'] ?? null) !== null ? new DateTimeImmutable($row['created_at']) : null,
        );
    }

    /**
     * Address of the profile picture, or null when there is none (initials are shown instead).
     */
    public function avatarUrl(): ?string
    {
        return avatarUrl($this->id, $this->avatar);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }
}
