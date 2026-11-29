<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';

/**
 * Numbers about one server's checks and incidents, for the server page.
 * Callers must already have checked the user may see the server.
 *
 * Uptime is the share of successful checks. Downtime is the time covered by incidents.
 */
final class StatsRepository
{
    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Percentage of successful checks in the last $seconds; null when there were no checks.
     */
    public function uptimePercent(int $serverId, int $seconds): ?float
    {
        $statement = $this->db->prepare(
            'SELECT count(*) AS total, count(*) FILTER (WHERE is_up) AS up
             FROM checks
             WHERE server_id = :server_id AND checked_at > now() - make_interval(secs => :seconds)'
        );
        $statement->execute(['server_id' => $serverId, 'seconds' => $seconds]);
        $row = $statement->fetch();

        return (int) $row['total'] === 0 ? null : 100 * (int) $row['up'] / (int) $row['total'];
    }

    /**
     * Downtime in the last $seconds: incident time inside that window (ongoing ones count until now),
     * the number of incidents that started in it, and when the latest one started.
     *
     * @return array{downtimeSeconds: int, incidentCount: int, ongoingCount: int, lastStartedAt: ?DateTimeImmutable}
     */
    public function incidentSummary(int $serverId, int $seconds): array
    {
        $statement = $this->db->prepare(
            'WITH window_start AS (SELECT now() - make_interval(secs => :seconds) AS at)
             SELECT
                 coalesce(sum(extract(epoch FROM coalesce(i.resolved_at, now()) - greatest(i.started_at, w.at))), 0) AS downtime,
                 count(*) FILTER (WHERE i.started_at > w.at) AS started_in_window,
                 count(*) FILTER (WHERE i.resolved_at IS NULL) AS ongoing,
                 max(i.started_at) AS last_started_at
             FROM window_start w
             LEFT JOIN incidents i
                 ON i.server_id = :server_id AND coalesce(i.resolved_at, now()) > w.at'
        );
        $statement->execute(['server_id' => $serverId, 'seconds' => $seconds]);
        $row = $statement->fetch();

        return [
            'downtimeSeconds' => (int) round((float) $row['downtime']),
            'incidentCount' => (int) $row['started_in_window'],
            'ongoingCount' => (int) $row['ongoing'],
            'lastStartedAt' => $row['last_started_at'] !== null ? new DateTimeImmutable($row['last_started_at']) : null,
        ];
    }

    /**
     * Response times of successful checks in the last $seconds.
     *
     * @return array{average: ?int, p95: ?int, min: ?int, max: ?int}
     */
    public function responseStats(int $serverId, int $seconds): array
    {
        $statement = $this->db->prepare(
            'SELECT round(avg(response_ms)) AS average,
                    round(percentile_cont(0.95) WITHIN GROUP (ORDER BY response_ms)) AS p95,
                    min(response_ms) AS min, max(response_ms) AS max
             FROM checks
             WHERE server_id = :server_id AND is_up AND response_ms IS NOT NULL
               AND checked_at > now() - make_interval(secs => :seconds)'
        );
        $statement->execute(['server_id' => $serverId, 'seconds' => $seconds]);
        $row = $statement->fetch();

        $int = static fn (mixed $value): ?int => $value !== null ? (int) $value : null;

        return ['average' => $int($row['average']), 'p95' => $int($row['p95']), 'min' => $int($row['min']), 'max' => $int($row['max'])];
    }

    /**
     * Average response time per interval over the last $seconds, oldest first. Intervals without
     * successful checks are included with a null average, so the chart can show a gap.
     *
     * @return list<array{start: DateTimeImmutable, average: ?int}>
     */
    public function responseSeries(int $serverId, int $seconds, int $bucketSeconds): array
    {
        $statement = $this->db->prepare(
            'WITH bounds AS (
                 SELECT date_bin(make_interval(secs => :bucket_a), now() - make_interval(secs => :seconds_a), \'2000-01-01\') AS first_bucket
             ),
             buckets AS (
                 SELECT generate_series(b.first_bucket, now(), make_interval(secs => :bucket_b)) AS start FROM bounds b
             ),
             averages AS (
                 SELECT date_bin(make_interval(secs => :bucket_c), checked_at, \'2000-01-01\') AS start, round(avg(response_ms)) AS average
                 FROM checks
                 WHERE server_id = :server_id AND is_up AND response_ms IS NOT NULL
                   AND checked_at > now() - make_interval(secs => :seconds_b)
                 GROUP BY 1
             )
             SELECT b.start, a.average
             FROM buckets b LEFT JOIN averages a ON a.start = b.start
             ORDER BY b.start'
        );
        $statement->execute([
            'server_id' => $serverId,
            'seconds_a' => $seconds, ## ? Native prepares can't reuse one placeholder
            'seconds_b' => $seconds,
            'bucket_a' => $bucketSeconds,
            'bucket_b' => $bucketSeconds,
            'bucket_c' => $bucketSeconds,
        ]);

        return array_map(static fn (array $row): array => [
            'start' => new DateTimeImmutable($row['start']),
            'average' => $row['average'] !== null ? (int) $row['average'] : null,
        ], $statement->fetchAll());
    }

    /**
     * For every server of a user: checks in $count periods of $bucketSeconds ending now (oldest first),
     * with how many were up and the average response time of the successful ones.
     * One pass over the checks, for the dashboard's uptime bars and sparklines.
     *
     * @return array<int, list<array{total: int, up: int, average: ?int}>> server id => periods
     */
    public function periodsByServer(int $userId, int $count, int $bucketSeconds): array
    {
        $statement = $this->db->prepare(
            'SELECT c.server_id,
                    floor(extract(epoch FROM now() - c.checked_at) / :bucket_a)::int AS periods_ago,
                    count(*) AS total,
                    count(*) FILTER (WHERE c.is_up) AS up,
                    round(avg(c.response_ms) FILTER (WHERE c.is_up)) AS average
             FROM checks c
             JOIN servers s ON s.id = c.server_id
             WHERE s.user_id = :user_id
               AND c.checked_at > now() - make_interval(secs => CAST(:bucket_b AS integer) * CAST(:count AS integer))
             GROUP BY 1, 2'
        );
        $statement->execute([
            'user_id' => $userId,
            'bucket_a' => $bucketSeconds, ## ? Native prepares can't reuse one placeholder
            'bucket_b' => $bucketSeconds,
            'count' => $count,
        ]);

        $empty = array_fill(0, $count, ['total' => 0, 'up' => 0, 'average' => null]);
        $result = [];

        foreach ($statement->fetchAll() as $row) {
            $index = $count - 1 - (int) $row['periods_ago']; ## ? 0 = oldest period, $count - 1 = the current one

            if ($index < 0 || $index >= $count)
                continue;

            $result[(int) $row['server_id']] ??= $empty;
            $result[(int) $row['server_id']][$index] = [
                'total' => (int) $row['total'],
                'up' => (int) $row['up'],
                'average' => $row['average'] !== null ? (int) $row['average'] : null,
            ];
        }

        return $result;
    }

    /**
     * Uptime in $count consecutive periods of $bucketSeconds ending now, oldest first.
     *
     * @return list<array{start: DateTimeImmutable, end: DateTimeImmutable, total: int, up: int}>
     */
    public function uptimeBars(int $serverId, int $count, int $bucketSeconds): array
    {
        $statement = $this->db->prepare(
            'WITH buckets AS (
                 SELECT n, now() - make_interval(secs => (:count_a - n) * :bucket_a) AS start,
                           now() - make_interval(secs => (:count_b - n - 1) * :bucket_b) AS end_at
                 FROM generate_series(0, :count_c - 1) AS n
             )
             SELECT b.start, b.end_at,
                    count(c.id) AS total,
                    count(c.id) FILTER (WHERE c.is_up) AS up
             FROM buckets b
             LEFT JOIN checks c
                 ON c.server_id = :server_id AND c.checked_at > b.start AND c.checked_at <= b.end_at
             GROUP BY b.n, b.start, b.end_at
             ORDER BY b.n'
        );
        $statement->execute([
            'server_id' => $serverId,
            'count_a' => $count, 'count_b' => $count, 'count_c' => $count,
            'bucket_a' => $bucketSeconds, 'bucket_b' => $bucketSeconds,
        ]);

        return array_map(static fn (array $row): array => [
            'start' => new DateTimeImmutable($row['start']),
            'end' => new DateTimeImmutable($row['end_at']),
            'total' => (int) $row['total'],
            'up' => (int) $row['up'],
        ], $statement->fetchAll());
    }
}
