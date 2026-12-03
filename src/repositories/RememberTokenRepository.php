<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/RememberToken.php';

final class RememberTokenRepository
{
    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function create(int $userId, string $selector, #[\SensitiveParameter] string $validatorHash, DateTimeImmutable $expiresAt): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at)
             VALUES (:user_id, :selector, :validator_hash, :expires_at)'
        );
        $statement->execute([
            'user_id' => $userId,
            'selector' => $selector,
            'validator_hash' => $validatorHash,
            'expires_at' => $expiresAt->format(DateTimeInterface::ATOM),
        ]);
    }

    /**
     * Finds a token that hasn't expired yet.
     */
    public function findValidBySelector(string $selector): ?RememberToken
    {
        $statement = $this->db->prepare(
            'SELECT selector, user_id, validator_hash, expires_at
             FROM remember_tokens
             WHERE selector = :selector AND expires_at > now()'
        );
        $statement->execute(['selector' => $selector]);

        $row = $statement->fetch();

        return $row === false ? null : RememberToken::fromRow($row);
    }

    public function deleteBySelector(string $selector): void
    {
        $statement = $this->db->prepare('DELETE FROM remember_tokens WHERE selector = :selector');
        $statement->execute(['selector' => $selector]);
    }

    /**
     * Ends "Keep me signed in" on every device of the user (e.g. after a password reset).
     */
    public function deleteForUser(int $userId): void
    {
        $statement = $this->db->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);
    }

    public function deleteExpired(): void
    {
        $this->db->exec('DELETE FROM remember_tokens WHERE expires_at <= now()');
    }
}
