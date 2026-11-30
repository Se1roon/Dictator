<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/Notification.php';

final class NotificationRepository
{
    /** After this many failed attempts an email is given up on */
    public const MAX_ATTEMPTS = 5;

    /** Wait before retry n (after the n-th failure), in seconds: 1 min, 5 min, 15 min, 1 h */
    private const RETRY_DELAYS = [1 => 60, 2 => 300, 3 => 900, 4 => 3600];

    /** While being sent, an email is "leased" for this long so another worker won't send it too */
    private const SENDING_LEASE_SECONDS = 300;

    private const COLUMNS = 'id, user_id, incident_id, kind, recipient, subject, body, status, attempts,
                             last_error, created_at, sent_at';

    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Queues an email for the worker to send.
     */
    public function enqueue(int $userId, ?int $incidentId, string $kind, string $recipient, string $subject, string $body): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO notifications (user_id, incident_id, kind, recipient, subject, body)
             VALUES (:user_id, :incident_id, :kind, :recipient, :subject, :body)'
        );
        $statement->execute([
            'user_id' => $userId,
            'incident_id' => $incidentId,
            'kind' => $kind,
            'recipient' => $recipient,
            'subject' => mb_substr($subject, 0, 255),
            'body' => $body,
        ]);
    }

    /**
     * Records an email that was already sent (or failed) right away, e.g. a test email.
     */
    public function record(int $userId, string $kind, string $recipient, string $subject, string $body, ?string $error): void
    {
        $statement = $this->db->prepare(
            "INSERT INTO notifications (user_id, kind, recipient, subject, body, status, attempts, last_error, sent_at)
             VALUES (:user_id, :kind, :recipient, :subject, :body,
                     CASE WHEN :failed_a THEN 'failed' ELSE 'sent' END, 1, :error,
                     CASE WHEN :failed_b THEN NULL ELSE now() END)"
        );
        $failed = $error !== null ? 'true' : 'false';
        $statement->execute([
            'user_id' => $userId,
            'kind' => $kind,
            'recipient' => $recipient,
            'subject' => mb_substr($subject, 0, 255),
            'body' => $body,
            'failed_a' => $failed,
            'failed_b' => $failed,
            'error' => $error !== null ? mb_substr($error, 0, 255) : null,
        ]);
    }

    /**
     * Worker only. Takes up to $limit emails that are due and counts the attempt.
     *
     * @return list<Notification>
     */
    public function claimDue(int $limit): array
    {
        $statement = $this->db->prepare(
            'UPDATE notifications
             SET attempts = attempts + 1,
                 next_attempt_at = now() + make_interval(secs => ' . self::SENDING_LEASE_SECONDS . ')
             WHERE id IN (
                 SELECT id FROM notifications
                 WHERE status = \'pending\' AND next_attempt_at <= now()
                 ORDER BY next_attempt_at
                 LIMIT :limit
                 FOR UPDATE SKIP LOCKED
             )
             RETURNING ' . self::COLUMNS
        );
        $statement->execute(['limit' => $limit]);

        return array_map(Notification::fromRow(...), $statement->fetchAll());
    }

    /**
     * Reset emails contain a working link: their body is removed once it no longer needs to be sent.
     */
    private const REDACT_BODY = "body = CASE WHEN kind = 'password_reset' THEN '[Removed after sending: contained a password reset link]' ELSE body END";

    public function markSent(int $id): void
    {
        $statement = $this->db->prepare(
            "UPDATE notifications SET status = 'sent', sent_at = now(), last_error = NULL, " . self::REDACT_BODY . ' WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    /**
     * Schedules a retry, or gives up after MAX_ATTEMPTS.
     *
     * @return bool true when it was given up on
     */
    public function markFailed(Notification $notification, string $error): bool
    {
        $giveUp = $notification->attempts >= self::MAX_ATTEMPTS;
        $retryIn = self::RETRY_DELAYS[$notification->attempts] ?? 3600;

        $statement = $this->db->prepare(
            $giveUp
                ? "UPDATE notifications SET status = 'failed', last_error = :error, " . self::REDACT_BODY . ' WHERE id = :id'
                : 'UPDATE notifications SET last_error = :error, next_attempt_at = now() + make_interval(secs => ' . $retryIn . ') WHERE id = :id'
        );
        $statement->execute(['id' => $notification->id, 'error' => mb_substr($error, 0, 255)]);

        return $giveUp;
    }

    public function lastCreatedAt(int $userId, string $kind): ?DateTimeImmutable
    {
        $statement = $this->db->prepare(
            'SELECT max(created_at) FROM notifications WHERE user_id = :user_id AND kind = :kind'
        );
        $statement->execute(['user_id' => $userId, 'kind' => $kind]);

        $value = $statement->fetchColumn();

        return is_string($value) ? new DateTimeImmutable($value) : null;
    }

    /**
     * The emails of these incidents, as [incident id => ['down' => Notification, 'recovery' => Notification]]
     * (the newest of each kind).
     *
     * @param list<int> $incidentIds
     * @return array<int, array<string, Notification>>
     */
    public function forIncidents(array $incidentIds): array
    {
        if ($incidentIds === [])
            return [];

        $placeholders = implode(', ', array_fill(0, count($incidentIds), '?'));
        $statement = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM notifications
             WHERE incident_id IN (' . $placeholders . ')
             ORDER BY created_at, id'
        );
        $statement->execute(array_values($incidentIds));

        $result = [];

        foreach ($statement->fetchAll() as $row) {
            $notification = Notification::fromRow($row);
            $result[$notification->incidentId][$notification->kind] = $notification; ## ? Later rows win: newest
        }

        return $result;
    }
}
