<?php

declare(strict_types=1);

require_once __DIR__ . '/Role.php';

/**
 * One account as the admin page shows it: who it is and how its servers are doing.
 * Built from users LEFT JOIN servers (see UserRepository::overview()).
 */
final readonly class UserOverview
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public Role $role,
        public DateTimeImmutable $joinedAt,
        public ?DateTimeImmutable $lastLoginAt,
        public int $serverCount,
        public int $downCount,   ## ? Down and not paused
        public int $pausedCount,
        public ?string $avatar = null,
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            name: $row['name'],
            email: $row['email'],
            role: Role::from($row['role']),
            joinedAt: new DateTimeImmutable($row['created_at']),
            lastLoginAt: $row['last_login_at'] !== null ? new DateTimeImmutable($row['last_login_at']) : null,
            serverCount: (int) $row['server_count'],
            downCount: (int) $row['down_count'],
            pausedCount: (int) $row['paused_count'],
            avatar: $row['avatar'] ?? null,
        );
    }

    public function avatarUrl(): ?string
    {
        return avatarUrl($this->id, $this->avatar);
    }
}
