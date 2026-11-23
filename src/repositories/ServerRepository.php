<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/Server.php';

/**
 * Every query is limited to one user's servers: a server belonging to someone else is
 * treated as not existing. This is the single place that decides who can see which server,
 * so roles (e.g. an admin seeing every server) can be added here later.
 */
final class ServerRepository
{
    private const COLUMNS = 'id, user_id, name, protocol, endpoint, check_interval_seconds,
                             timeout_seconds, alerts_enabled, paused_at, created_at, updated_at';

    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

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
    ): bool {
        $statement = $this->db->prepare(
            'UPDATE servers
             SET name = :name, protocol = :protocol, endpoint = :endpoint,
                 check_interval_seconds = :interval, alerts_enabled = :alerts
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
     * Pausing keeps the original pause time if the server is already paused.
     */
    public function setPaused(int $id, int $userId, bool $paused): bool
    {
        $statement = $this->db->prepare(
            $paused
                ? 'UPDATE servers SET paused_at = coalesce(paused_at, now()) WHERE id = :id AND user_id = :user_id'
                : 'UPDATE servers SET paused_at = NULL WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);

        return $statement->rowCount() === 1;
    }

    public function delete(int $id, int $userId): bool
    {
        $statement = $this->db->prepare('DELETE FROM servers WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $id, 'user_id' => $userId]);

        return $statement->rowCount() === 1;
    }
}
