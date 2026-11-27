<?php

declare(strict_types=1);

/**
 * A user's email alert settings (workspace defaults for servers with email alerts on).
 */
final readonly class AlertSettings
{
    /** Failed checks in a row => label. Also decides when a server counts as down. */
    public const THRESHOLDS = [
        1 => '1 failed check',
        2 => '2 consecutive failed checks',
        3 => '3 consecutive failed checks',
        5 => '5 consecutive failed checks',
    ];

    public const DEFAULT_THRESHOLD = 2;

    public function __construct(
        public int $userId,
        public string $recipientEmail,
        public bool $notifyDown,
        public bool $notifyRecovery,
        public int $failureThreshold,
    ) {}

    /**
     * From alert_settings LEFT JOIN users: missing settings fall back to the defaults.
     */
    public static function fromRow(array $row): self
    {
        return new self(
            userId: (int) $row['user_id'],
            recipientEmail: $row['recipient_email'],
            notifyDown: (bool) $row['notify_down'],
            notifyRecovery: (bool) $row['notify_recovery'],
            failureThreshold: (int) $row['failure_threshold'],
        );
    }

    public function thresholdLabel(): string
    {
        return self::THRESHOLDS[$this->failureThreshold]
            ?? $this->failureThreshold . ' consecutive failed checks';
    }

    /**
     * "Down & recovery", "Down only", "Recovery only" or "Off".
     */
    public function kindsLabel(): string
    {
        return match (true) {
            $this->notifyDown && $this->notifyRecovery => 'Down & recovery',
            $this->notifyDown => 'Down only',
            $this->notifyRecovery => 'Recovery only',
            default => 'Off',
        };
    }
}
