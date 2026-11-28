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
     * How many checks one server had on one day (UTC), and how many of them were up.
     *
     * @return array{total: int, up: int}
     */
    public function countForDay(int $serverId, DateTimeImmutable $day): array
    {
        $statement = $this->db->prepare(
            'SELECT count(*) AS total, count(*) FILTER (WHERE is_up) AS up
             FROM checks
             WHERE server_id = :server_id AND checked_at >= :day_start AND checked_at < :day_end'
        );
        $statement->execute(['server_id' => $serverId] + self::dayBounds($day));
        $row = $statement->fetch();

        return ['total' => (int) $row['total'], 'up' => (int) $row['up']];
    }

    /**
     * One page of a server's checks on one day (UTC), newest first.
     *
     * @param bool|null $isUp only successful (true) or failed (false) checks; null for all
     * @return list<Check>
     */
    public function pageForDay(int $serverId, DateTimeImmutable $day, ?bool $isUp, int $limit, int $offset): array
    {
        $filter = $isUp === null ? '' : ' AND is_up = ' . ($isUp ? 'true' : 'false');

        $statement = $this->db->prepare(
            'SELECT id, server_id, checked_at, is_up, response_ms, status_code, error
             FROM checks
             WHERE server_id = :server_id AND checked_at >= :day_start AND checked_at < :day_end' . $filter . '
             ORDER BY checked_at DESC, id DESC
             LIMIT :limit OFFSET :offset'
        );
        $statement->execute(['server_id' => $serverId, 'limit' => $limit, 'offset' => $offset] + self::dayBounds($day));

        return array_map(Check::fromRow(...), $statement->fetchAll());
    }

    /**
     * @return array{day_start: string, day_end: string}
     */
    private static function dayBounds(DateTimeImmutable $day): array
    {
        $start = $day->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0);

        return [
            'day_start' => $start->format(DateTimeInterface::ATOM),
            'day_end' => $start->modify('+1 day')->format(DateTimeInterface::ATOM),
        ];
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
