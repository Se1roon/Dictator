<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';

/**
 * Reset links and the requests for them. Tokens are random and only their SHA-256 hash is stored.
 */
final class PasswordResetRepository
{
    public const LINK_MINUTES = 60;

    private const KEEP_REQUESTS = '1 day'; ## ? Older requests no longer count towards any limit

    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function recordRequest(string $email, string $ip): void
    {
        $this->db->exec("DELETE FROM password_reset_requests WHERE requested_at < now() - interval '" . self::KEEP_REQUESTS . "'");
        $this->db->exec('DELETE FROM password_resets WHERE expires_at < now() - interval \'' . self::KEEP_REQUESTS . '\'');

        $statement = $this->db->prepare('INSERT INTO password_reset_requests (email, ip) VALUES (lower(:email), :ip)');
        $statement->execute(['email' => $email, 'ip' => $ip]);
    }

    /**
     * How many links were requested in the last $seconds for this email, and from this IP.
     *
     * @return array{email: int, ip: int}
     */
    public function recentRequests(string $email, string $ip, int $seconds): array
    {
        $statement = $this->db->prepare(
            'SELECT count(*) FILTER (WHERE email = lower(:email)) AS by_email,
                    count(*) FILTER (WHERE ip = :ip) AS by_ip
             FROM password_reset_requests
             WHERE requested_at > now() - make_interval(secs => :seconds)'
        );
        $statement->execute(['email' => $email, 'ip' => $ip, 'seconds' => $seconds]);
        $row = $statement->fetch();

        return ['email' => (int) $row['by_email'], 'ip' => (int) $row['by_ip']];
    }

    /**
     * Creates a new link for the user; earlier unused links stop working.
     *
     * @return string the token for the link (only its hash is stored)
     */
    public function create(int $userId): string
    {
        $token = bin2hex(random_bytes(32));

        $this->db->prepare('DELETE FROM password_resets WHERE user_id = :user_id AND used_at IS NULL')
            ->execute(['user_id' => $userId]);

        $statement = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, now() + make_interval(mins => :minutes))'
        );
        $statement->execute(['user_id' => $userId, 'token_hash' => self::hash($token), 'minutes' => self::LINK_MINUTES]);

        return $token;
    }

    /**
     * The user id of a link that is unused and not expired; null otherwise.
     * $lock: lock the row until the end of the transaction, so the same link can't be used twice at once.
     */
    public function findValid(#[\SensitiveParameter] string $token, bool $lock = false): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token))
            return null;

        $statement = $this->db->prepare(
            'SELECT id, user_id FROM password_resets
             WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > now()' . ($lock ? ' FOR UPDATE' : '')
        );
        $statement->execute(['token_hash' => self::hash($token)]);

        $row = $statement->fetch();

        return $row === false ? null : ['id' => (int) $row['id'], 'userId' => (int) $row['user_id']];
    }

    /**
     * Marks the link as used and removes the user's other links.
     */
    public function consume(int $id, int $userId): void
    {
        $this->db->prepare('UPDATE password_resets SET used_at = now() WHERE id = :id')->execute(['id' => $id]);
        $this->db->prepare('DELETE FROM password_resets WHERE user_id = :user_id AND id <> :id')
            ->execute(['user_id' => $userId, 'id' => $id]);
    }

    private static function hash(#[\SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
