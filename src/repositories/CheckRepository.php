<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/Check.php';
require_once dirname(__DIR__) . '/monitoring/CheckResult.php';

final class CheckRepository
{
    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function insert(int $serverId, CheckResult $result): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO checks (server_id, is_up, response_ms, status_code, error)
             VALUES (:server_id, :is_up, :response_ms, :status_code, :error)'
        );
        $statement->execute([
            'server_id' => $serverId,
            'is_up' => $result->isUp ? 'true' : 'false',
            'response_ms' => $result->responseMs,
            'status_code' => $result->statusCode,
            'error' => $result->error,
        ]);
    }

    /**
     * The newest checks of one server. Callers must already have checked the user may see it.
     *
     * @return list<Check>
     */
    public function latestForServer(int $serverId, int $limit): array
    {
        $statement = $this->db->prepare(
            'SELECT id, server_id, checked_at, is_up, response_ms, status_code, error
             FROM checks WHERE server_id = :server_id
             ORDER BY checked_at DESC, id DESC
             LIMIT :limit'
        );
        $statement->execute(['server_id' => $serverId, 'limit' => $limit]);

        return array_map(Check::fromRow(...), $statement->fetchAll());
    }

    /**
     * @return int how many checks were deleted
     */
    public function deleteOlderThan(int $days): int
    {
        $statement = $this->db->prepare('DELETE FROM checks WHERE checked_at < now() - make_interval(days => :days)');
        $statement->execute(['days' => $days]);

        return $statement->rowCount();
    }
}
