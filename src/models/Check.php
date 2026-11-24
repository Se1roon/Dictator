<?php

declare(strict_types=1);

/**
 * One stored check result (a row of the checks table).
 */
final readonly class Check
{
    public function __construct(
        public int $id,
        public int $serverId,
        public DateTimeImmutable $checkedAt,
        public bool $isUp,
        public ?int $responseMs,
        public ?int $statusCode,
        public ?string $error,
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            serverId: (int) $row['server_id'],
            checkedAt: new DateTimeImmutable($row['checked_at']),
            isUp: (bool) $row['is_up'],
            responseMs: $row['response_ms'] !== null ? (int) $row['response_ms'] : null,
            statusCode: $row['status_code'] !== null ? (int) $row['status_code'] : null,
            error: $row['error'],
        );
    }
}
