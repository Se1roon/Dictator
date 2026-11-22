<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';

final class LoginAttemptRepository
{
    private const KEEP_FOR = '1 day'; ## ? Older attempts are deleted; they no longer affect any limit

    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function record(string $email, string $ip): void
    {
        $this->db->exec("DELETE FROM login_attempts WHERE attempted_at < now() - interval '" . self::KEEP_FOR . "'");

        $statement = $this->db->prepare('INSERT INTO login_attempts (email, ip) VALUES (lower(:email), :ip)');
        $statement->execute(['email' => $email, 'ip' => $ip]);
    }

    /**
     * Seconds until fewer than $max attempts for this email from this IP remain in the window; 0 if already fewer.
     */
    public function secondsUntilBelowLimitForEmail(string $email, string $ip, int $max, int $windowSeconds): int
    {
        return $this->secondsUntilBelowLimit('email = lower(:email) AND ip = :ip', [
            'email' => $email,
            'ip' => $ip,
        ], $max, $windowSeconds);
    }

    /**
     * Seconds until fewer than $max attempts from this IP (any email) remain in the window; 0 if already fewer.
     */
    public function secondsUntilBelowLimitForIp(string $ip, int $max, int $windowSeconds): int
    {
        return $this->secondsUntilBelowLimit('ip = :ip', ['ip' => $ip], $max, $windowSeconds);
    }

    public function clear(string $email, string $ip): void
    {
        $statement = $this->db->prepare('DELETE FROM login_attempts WHERE email = lower(:email) AND ip = :ip');
        $statement->execute(['email' => $email, 'ip' => $ip]);
    }

    /**
     * Looks at the $max-th most recent attempt in the window: once it leaves the window, the count drops below $max.
     */
    private function secondsUntilBelowLimit(string $condition, array $parameters, int $max, int $windowSeconds): int
    {
        $statement = $this->db->prepare(
            'SELECT ceil(extract(epoch FROM attempted_at + make_interval(secs => :window_a) - now()))::int
             FROM login_attempts
             WHERE ' . $condition . ' AND attempted_at > now() - make_interval(secs => :window_b)
             ORDER BY attempted_at DESC
             OFFSET :offset LIMIT 1'
        );
        $statement->execute($parameters + [
            'window_a' => $windowSeconds, ## ? Native prepares can't reuse one placeholder twice
            'window_b' => $windowSeconds,
            'offset' => $max - 1,
        ]);

        $seconds = $statement->fetchColumn();

        return $seconds === false ? 0 : max(0, (int) $seconds);
    }
}
