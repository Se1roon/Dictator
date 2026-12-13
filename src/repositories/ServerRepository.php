<?php

declare(strict_types=1);

require_once __DIR__ . '/Repository.php';
require_once dirname(__DIR__) . '/models/Server.php';
require_once dirname(__DIR__) . '/monitoring/CheckResult.php';
require_once dirname(__DIR__) . '/models/AlertSettings.php';

/**
 * Every query is limited to one user's servers: a server belonging to someone else is
 * treated as not existing. This is the single place that decides who can see which server.
 *
 * The exceptions are claimDue() and applyCheckResult(), used only by the check worker, and
 * allGroupedByUser(), used only by the admin page (read-only, behind AppController::requireAdmin()).
 */
final class ServerRepository extends Repository
{
    private const COLUMNS = 'id, user_id, name, protocol, endpoint, check_interval_seconds,
                             timeout_seconds, alerts_enabled, paused_at, created_at, updated_at,
                             status, consecutive_failures, last_checked_at, last_response_ms,
                             last_status_code, last_error';

    private const RESET_MONITORING = "status = 'pending', consecutive_failures = 0, failing_since = NULL,
                                      last_checked_at = NULL, last_response_ms = NULL, last_status_code = NULL,
                                      last_error = NULL";

    /**
     * @return list<Server> sorted by name
     */
    public function allForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM servers WHERE user_id = :user_id ORDER BY lower(name), id'
        );
        $statement->execute(['user_id' => $userId]);

        return array_map(Server::fromRow(...), $statement->fetchAll());
    }

    /**
     * Every account's servers, for the admin page only.
     *
     * @return array<int, list<Server>> user id => that user's servers, sorted by name
     */
    public function allGroupedByUser(): array
    {
        $statement = $this->db->query('SELECT ' . self::COLUMNS . ' FROM servers ORDER BY user_id, lower(name), id');

        $servers = [];
        foreach ($statement->fetchAll() as $row)
            $servers[(int) $row['user_id']][] = Server::fromRow($row);

        return $servers;
    }

    public function findForUser(int $id, int $userId): ?Server
    {
        $statement = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM servers WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);

        $row = $statement->fetch();

        return $row === false ? null : Server::fromRow($row);
    }

    public function create(
        int $userId,
        string $name,
        string $protocol,
        string $endpoint,
        int $checkIntervalSeconds,
        bool $alertsEnabled,
    ): Server {
        $statement = $this->db->prepare(
            'INSERT INTO servers (user_id, name, protocol, endpoint, check_interval_seconds, alerts_enabled)
             VALUES (:user_id, :name, :protocol, :endpoint, :interval, :alerts)
             RETURNING ' . self::COLUMNS
        );
        $statement->execute([
            'user_id' => $userId,
            'name' => $name,
            'protocol' => $protocol,
            'endpoint' => $endpoint,
            'interval' => $checkIntervalSeconds,
            'alerts' => $alertsEnabled ? 'true' : 'false',
        ]);

        return Server::fromRow($statement->fetch());
    }

    /**
     * Saves the settings and schedules a check right away.
     *
     * @param bool $targetChanged endpoint or protocol changed: the old status no longer applies
     * @return bool false when the server doesn't exist or isn't this user's
     */
    public function update(
        int $id,
        int $userId,
        string $name,
        string $protocol,
        string $endpoint,
        int $checkIntervalSeconds,
        bool $alertsEnabled,
        bool $targetChanged,
    ): bool {
        $statement = $this->db->prepare(
            'UPDATE servers
             SET name = :name, protocol = :protocol, endpoint = :endpoint,
                 check_interval_seconds = :interval, alerts_enabled = :alerts,
                 next_check_at = now()' . ($targetChanged ? ', ' . self::RESET_MONITORING : '') . '
             WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'id' => $id,
            'user_id' => $userId,
            'name' => $name,
            'protocol' => $protocol,
            'endpoint' => $endpoint,
            'interval' => $checkIntervalSeconds,
            'alerts' => $alertsEnabled ? 'true' : 'false',
        ]);

        return $statement->rowCount() === 1;
    }

    /**
     * Pausing keeps the original pause time if the server is already paused, and forgets the up/down
     * status: after resuming, the server starts fresh (Pending) and is checked right away.
     * The last check's result is kept for display.
     */
    public function setPaused(int $id, int $userId, bool $paused): bool
    {
        $statement = $this->db->prepare(
            $paused
                ? "UPDATE servers
                   SET paused_at = coalesce(paused_at, now()), status = 'pending', consecutive_failures = 0, failing_since = NULL
                   WHERE id = :id AND user_id = :user_id"
                : 'UPDATE servers SET paused_at = NULL, next_check_at = now() WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);

        return $statement->rowCount() === 1;
    }

    public function setAlertsEnabled(int $id, int $userId, bool $enabled): bool
    {
        $statement = $this->db->prepare(
            'UPDATE servers SET alerts_enabled = :enabled WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(['id' => $id, 'user_id' => $userId, 'enabled' => $enabled ? 'true' : 'false']);

        return $statement->rowCount() === 1;
    }

    public function delete(int $id, int $userId): bool
    {
        $statement = $this->db->prepare('DELETE FROM servers WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $id, 'user_id' => $userId]);

        return $statement->rowCount() === 1;
    }

    /**
     * Worker only. Takes up to $limit active servers whose check is due and moves their next check
     * one interval ahead, in one statement. SKIP LOCKED means two workers never take the same server.
     *
     * @return list<Server>
     */
    public function claimDue(int $limit): array
    {
        $statement = $this->db->prepare(
            'UPDATE servers
             SET next_check_at = now() + make_interval(secs => check_interval_seconds)
             WHERE id IN (
                 SELECT id FROM servers
                 WHERE paused_at IS NULL AND next_check_at <= now()
                 ORDER BY next_check_at
                 LIMIT :limit
                 FOR UPDATE SKIP LOCKED
             )
             RETURNING ' . self::COLUMNS
        );
        $statement->execute(['limit' => $limit]);

        return array_map(Server::fromRow(...), $statement->fetchAll());
    }

    /**
     * Worker only. Stores the latest result on the server and updates its status:
     * - a successful check makes it "up" and resets the failure count;
     * - a failed check makes it "down" once enough checks in a row have failed (the owner's
     *   failure threshold from alert settings, default 2); before that the status stays as it was.
     * failing_since remembers when the current streak of failures began.
     *
     * The result is ignored (null returned) if, while it was being checked, the server was deleted,
     * paused, or given a different endpoint or protocol: it no longer describes the server.
     *
     * @param Server $server the server as it was when the check started
     * @return array{previous: string, current: string, failingSince: ?DateTimeImmutable}|null
     */
    public function applyCheckResult(Server $server, CheckResult $result): ?array
    {
        $statement = $this->db->prepare(
            "WITH previous AS (
                 SELECT id, status FROM servers
                 WHERE id = :id AND paused_at IS NULL AND endpoint = :endpoint AND protocol = :protocol
                 FOR UPDATE
             )
             UPDATE servers AS s
             SET consecutive_failures = CASE WHEN :is_up_a THEN 0 ELSE s.consecutive_failures + 1 END,
                 status = CASE
                     WHEN :is_up_b THEN 'up'
                     WHEN s.consecutive_failures + 1 >= coalesce(
                         (SELECT failure_threshold FROM alert_settings WHERE user_id = s.user_id),
                         :default_threshold
                     ) THEN 'down'
                     ELSE s.status
                 END,
                 failing_since = CASE WHEN :is_up_c THEN NULL ELSE coalesce(s.failing_since, now()) END,
                 last_checked_at = now(),
                 last_response_ms = :response_ms,
                 last_status_code = :status_code,
                 last_error = :error
             FROM previous
             WHERE s.id = previous.id
             RETURNING previous.status AS previous_status, s.status AS current_status, s.failing_since"
        );
        $isUp = $result->isUp ? 'true' : 'false';
        $statement->execute([
            'id' => $server->id,
            'endpoint' => $server->endpoint,
            'protocol' => $server->protocol,
            'is_up_a' => $isUp, ## ? Native prepares can't reuse one placeholder
            'is_up_b' => $isUp,
            'is_up_c' => $isUp,
            'default_threshold' => AlertSettings::DEFAULT_THRESHOLD,
            'response_ms' => $result->responseMs,
            'status_code' => $result->statusCode,
            'error' => $result->error,
        ]);

        $row = $statement->fetch();

        if ($row === false)
            return null;

        return [
            'previous' => $row['previous_status'],
            'current' => $row['current_status'],
            'failingSince' => $row['failing_since'] !== null ? new DateTimeImmutable($row['failing_since']) : null,
        ];
    }
}
