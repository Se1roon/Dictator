<?php

declare(strict_types=1);

final readonly class RememberToken
{
    public function __construct(
        public string $selector,
        public int $userId,
        public string $validatorHash,
        public DateTimeImmutable $expiresAt,
    ) {}

    /**
     * Builds a RememberToken from a row of the remember_tokens table.
     */
    public static function fromRow(array $row): self
    {
        return new self(
            selector: $row['selector'],
            userId: (int) $row['user_id'],
            validatorHash: $row['validator_hash'],
            expiresAt: new DateTimeImmutable($row['expires_at']),
        );
    }
}
