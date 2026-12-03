<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/User.php';
require_once dirname(__DIR__) . '/models/UserCredentials.php';
require_once dirname(__DIR__) . '/exceptions/EmailAlreadyTakenException.php';

final class UserRepository
{
    ## ? Only what User needs. The password hash is read in one place: findCredentialsByEmail().
    private const COLUMNS = 'id, name, email, password_changed_at';

    private const UNIQUE_VIOLATION = '23505'; ## ? Postgres SQLSTATE code

    private readonly PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function findById(int $id): ?User
    {
        $statement = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : User::fromRow($row);
    }

    /**
     * Finds a user by email, ignoring letter case.
     */
    public function findByEmail(string $email): ?User
    {
        $statement = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE lower(email) = lower(:email)'
        );
        $statement->execute(['email' => $email]);

        $row = $statement->fetch();

        return $row === false ? null : User::fromRow($row);
    }

    /**
     * The user and their password hash, for checking a password when signing in. Ignores letter case.
     */
    public function findCredentialsByEmail(string $email): ?UserCredentials
    {
        $statement = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ', password_hash FROM users WHERE lower(email) = lower(:email)'
        );
        $statement->execute(['email' => $email]);

        $row = $statement->fetch();

        return $row === false ? null : new UserCredentials(User::fromRow($row), $row['password_hash']);
    }

    /**
     * @throws EmailAlreadyTakenException when another account uses this email.
     */
    public function create(string $name, string $email, #[\SensitiveParameter] string $passwordHash): User
    {
        $statement = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash)
             VALUES (:name, :email, :password_hash)
             RETURNING ' . self::COLUMNS
        );

        try {
            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::UNIQUE_VIOLATION)
                throw new EmailAlreadyTakenException($email, $exception);

            throw $exception;
        }

        return User::fromRow($statement->fetch());
    }

    public function updateLastLogin(int $id): void
    {
        $statement = $this->db->prepare('UPDATE users SET last_login_at = now() WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * Same password, newer hash (rehash on login). Doesn't count as a password change.
     */
    public function updatePasswordHash(int $id, #[\SensitiveParameter] string $passwordHash): void
    {
        $statement = $this->db->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $statement->execute(['id' => $id, 'password_hash' => $passwordHash]);
    }

    /**
     * A new password. Sessions signed in before now are ended (see Auth::user()).
     */
    public function changePassword(int $id, #[\SensitiveParameter] string $passwordHash): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET password_hash = :password_hash, password_changed_at = now() WHERE id = :id'
        );
        $statement->execute(['id' => $id, 'password_hash' => $passwordHash]);
    }
}
