<?php

declare(strict_types=1);

/**
 * One alert email: queued, sent or failed.
 */
final readonly class Notification
{
    public function __construct(
        public int $id,
        public int $userId,
        public ?int $incidentId,
        public string $kind,       ## ? down, recovery or test
        public string $recipient,
        public string $subject,
        public string $body,
        public string $status,     ## ? pending, sent or failed
        public int $attempts,
        public ?string $lastError,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $sentAt,
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            incidentId: $row['incident_id'] !== null ? (int) $row['incident_id'] : null,
            kind: $row['kind'],
            recipient: $row['recipient'],
            subject: $row['subject'],
            body: $row['body'],
            status: $row['status'],
            attempts: (int) $row['attempts'],
            lastError: $row['last_error'],
            createdAt: new DateTimeImmutable($row['created_at']),
            sentAt: $row['sent_at'] !== null ? new DateTimeImmutable($row['sent_at']) : null,
        );
    }

    /**
     * Waiting to be sent again after a failed attempt.
     */
    public function isRetrying(): bool
    {
        return $this->status === 'pending' && $this->lastError !== null;
    }

    /**
     * "Down alert delivered", "Recovery email pending", "Down alert retrying", "Down alert failed", ...
     */
    public function label(): string
    {
        $state = match (true) {
            $this->status === 'sent' => 'delivered',
            $this->status === 'failed' => 'failed',
            $this->isRetrying() => 'retrying',
            default => 'pending',
        };

        return t('emails.state.' . ($this->kind === 'recovery' ? 'recovery' : 'down') . '_' . $state);
    }
}
