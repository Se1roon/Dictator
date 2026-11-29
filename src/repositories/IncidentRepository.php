<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/Incident.php';

/**
 * Like ServerRepository, every read is limited to one user's servers.
 * open() and close() are called by the worker and by server actions (pause, endpoint change).
 */
final class IncidentRepository
{
    private const SELECT = 'SELECT i.id, i.server_id, i.started_at, i.resolved_at, i.close_reason, i.cause, i.status_code,
                                   s.name AS server_name, s.endpoint AS server_endpoint, s.protocol AS server_protocol
                            FROM incidents i
                            JOIN servers s ON s.id = i.server_id';

    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Opens an incident for a server that just went down. Does nothing if one is already ongoing.
     *
     * @return int|null the new incident's id; null if one was already ongoing
     */
    public function open(int $serverId, DateTimeImmutable $startedAt, string $cause, ?int $statusCode): ?int
    {
        $statement = $this->db->prepare(
            'INSERT INTO incidents (server_id, started_at, cause, status_code)
             VALUES (:server_id, :started_at, :cause, :status_code)
             ON CONFLICT (server_id) WHERE resolved_at IS NULL DO NOTHING
             RETURNING id'
        );
        $statement->execute([
            'server_id' => $serverId,
            'started_at' => $startedAt->format('Y-m-d H:i:s.uP'),
            'cause' => $cause,
            'status_code' => $statusCode,
        ]);

        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /**
     * Closes the server's ongoing incident, if any.
     *
     * @param string $reason recovered, paused or endpoint_changed
     * @return int|null the closed incident's id; null if none was ongoing
     */
    public function close(int $serverId, string $reason): ?int
    {
        $statement = $this->db->prepare(
            'UPDATE incidents SET resolved_at = now(), close_reason = :reason
             WHERE server_id = :server_id AND resolved_at IS NULL
             RETURNING id'
        );
        $statement->execute(['server_id' => $serverId, 'reason' => $reason]);

        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /**
     * Worker only (no user check): one incident with its server's name and endpoint.
     */
    public function find(int $id): ?Incident
    {
        $statement = $this->db->prepare(self::SELECT . ' WHERE i.id = :id');
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : Incident::fromRow($row);
    }

    /**
     * @return list<Incident> longest-running first
     */
    public function ongoingForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            self::SELECT . ' WHERE s.user_id = :user_id AND i.resolved_at IS NULL ORDER BY i.started_at'
        );
        $statement->execute(['user_id' => $userId]);

        return array_map(Incident::fromRow(...), $statement->fetchAll());
    }

    public function countOngoingForUser(int $userId): int
    {
        $statement = $this->db->prepare(
            'SELECT count(*) FROM incidents i JOIN servers s ON s.id = i.server_id
             WHERE s.user_id = :user_id AND i.resolved_at IS NULL'
        );
        $statement->execute(['user_id' => $userId]);

        return (int) $statement->fetchColumn();
    }

    /**
     * The user's latest incident events (an incident starting or ending), newest first.
     *
     * @return list<Incident>
     */
    public function recentForUser(int $userId, int $limit): array
    {
        $statement = $this->db->prepare(
            self::SELECT . ' WHERE s.user_id = :user_id
                             ORDER BY coalesce(i.resolved_at, i.started_at) DESC, i.id DESC
                             LIMIT :limit'
        );
        $statement->execute(['user_id' => $userId, 'limit' => $limit]);

        return array_map(Incident::fromRow(...), $statement->fetchAll());
    }

    /**
     * A server's incidents that started in the last $days days (ongoing ones included), newest first.
     *
     * @return list<Incident>
     */
    public function forServer(int $serverId, int $userId, int $days): array
    {
        $statement = $this->db->prepare(
            self::SELECT . ' WHERE i.server_id = :server_id AND s.user_id = :user_id
                             AND (i.started_at >= now() - make_interval(days => :days) OR i.resolved_at IS NULL)
                             ORDER BY i.started_at DESC, i.id DESC'
        );
        $statement->execute(['server_id' => $serverId, 'user_id' => $userId, 'days' => $days]);

        return array_map(Incident::fromRow(...), $statement->fetchAll());
    }

    public function ongoingForServer(int $serverId, int $userId): ?Incident
    {
        $statement = $this->db->prepare(
            self::SELECT . ' WHERE i.server_id = :server_id AND s.user_id = :user_id AND i.resolved_at IS NULL'
        );
        $statement->execute(['server_id' => $serverId, 'user_id' => $userId]);

        $row = $statement->fetch();

        return $row === false ? null : Incident::fromRow($row);
    }

    /**
     * Closed incidents that started in the last $days days, newest first.
     *
     * @param int|null    $serverId only this server
     * @param string|null $search   matches the server name or the cause, ignoring case
     * @return list<Incident>
     */
    public function closedForUser(int $userId, int $days, ?int $serverId, ?string $search, int $limit): array
    {
        $conditions = ['s.user_id = :user_id', 'i.resolved_at IS NOT NULL', 'i.started_at >= now() - make_interval(days => :days)'];
        $parameters = ['user_id' => $userId, 'days' => $days, 'limit' => $limit];

        if ($serverId !== null) {
            $conditions[] = 'i.server_id = :server_id';
            $parameters['server_id'] = $serverId;
        }

        if ($search !== null && $search !== '') {
            ## ? "!" escapes typed % and _ so they match literally. (Not a backslash: PDO's SQL parser
            ## ? would read '\' as an unfinished string and miss the placeholders after it.)
            $conditions[] = "(s.name ILIKE :search_name ESCAPE '!' OR i.cause ILIKE :search_cause ESCAPE '!')";
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $parameters['search_name'] = $pattern;
            $parameters['search_cause'] = $pattern;
        }

        $statement = $this->db->prepare(
            self::SELECT . ' WHERE ' . implode(' AND ', $conditions) . ' ORDER BY i.started_at DESC, i.id DESC LIMIT :limit'
        );
        $statement->execute($parameters);

        return array_map(Incident::fromRow(...), $statement->fetchAll());
    }
}
