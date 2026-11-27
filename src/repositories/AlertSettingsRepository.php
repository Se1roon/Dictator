<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/AlertSettings.php';

final class AlertSettingsRepository
{
    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * The user's settings; users who never saved any get the defaults (their account email, etc.).
     */
    public function forUser(int $userId): AlertSettings
    {
        $statement = $this->db->prepare(
            'SELECT u.id AS user_id,
                    coalesce(a.recipient_email, u.email) AS recipient_email,
                    coalesce(a.notify_down, true) AS notify_down,
                    coalesce(a.notify_recovery, true) AS notify_recovery,
                    coalesce(a.failure_threshold, ' . AlertSettings::DEFAULT_THRESHOLD . ') AS failure_threshold
             FROM users u
             LEFT JOIN alert_settings a ON a.user_id = u.id
             WHERE u.id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);

        $row = $statement->fetch();

        if ($row === false)
            throw new \RuntimeException('User not found: ' . $userId);

        return AlertSettings::fromRow($row);
    }

    public function save(AlertSettings $settings): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO alert_settings (user_id, recipient_email, notify_down, notify_recovery, failure_threshold)
             VALUES (:user_id, :recipient_email, :notify_down, :notify_recovery, :failure_threshold)
             ON CONFLICT (user_id) DO UPDATE
             SET recipient_email = EXCLUDED.recipient_email,
                 notify_down = EXCLUDED.notify_down,
                 notify_recovery = EXCLUDED.notify_recovery,
                 failure_threshold = EXCLUDED.failure_threshold'
        );
        $statement->execute([
            'user_id' => $settings->userId,
            'recipient_email' => $settings->recipientEmail,
            'notify_down' => $settings->notifyDown ? 'true' : 'false',
            'notify_recovery' => $settings->notifyRecovery ? 'true' : 'false',
            'failure_threshold' => $settings->failureThreshold,
        ]);
    }
}
