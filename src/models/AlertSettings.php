<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/helpers.php';

/**
 * A user's email alert settings (workspace defaults for servers with email alerts on).
 */
final readonly class AlertSettings
{
    /** Failed checks in a row that are offered. Also decides when a server counts as down. */
    public const THRESHOLDS = [1, 2, 3, 5];

    public const DEFAULT_THRESHOLD = 2;

    public function __construct(
        public int $userId,
        public string $recipientEmail,
        public bool $notifyDown,
        public bool $notifyRecovery,
        public int $failureThreshold,
        public string $locale = 'en', ## ? The account's language: alert emails are written in it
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
            locale: $row['locale'] ?? 'en',
        );
    }

    public function thresholdLabel(): string
    {
        return self::thresholdLabelFor($this->failureThreshold);
    }

    /**
     * "1 failed check", "3 consecutive failed checks" (in the request's language).
     */
    public static function thresholdLabelFor(int $failures): string
    {
        return tn('alerts.threshold', $failures);
    }

    /**
     * Which emails are on: 'both', 'down', 'recovery' or 'off' (texts: alerts.kinds.<value>).
     */
    public function kinds(): string
    {
        return match (true) {
            $this->notifyDown && $this->notifyRecovery => 'both',
            $this->notifyDown => 'down',
            $this->notifyRecovery => 'recovery',
            default => 'off',
        };
    }

    /**
     * "Down & recovery", "Down only", "Recovery only" or "Off".
     */
    public function kindsLabel(): string
    {
        return t('alerts.kinds.' . $this->kinds());
    }
}
