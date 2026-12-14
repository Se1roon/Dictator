<?php

declare(strict_types=1);

require_once __DIR__ . '/Repository.php';
require_once dirname(__DIR__) . '/models/User.php';
require_once dirname(__DIR__) . '/models/UserCredentials.php';
require_once dirname(__DIR__) . '/models/UserOverview.php';
require_once dirname(__DIR__) . '/exceptions/EmailAlreadyTakenException.php';

final class UserRepository extends Repository
{
    ## ? Only what User needs. The password hash is read in one place: findCredentialsByEmail().
    private const COLUMNS = 'id, name, email, password_changed_at, role, locale, avatar, created_at';

    private const UNIQUE_VIOLATION = '23505'; ## ? Postgres SQLSTATE code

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
    public function create(string $name, string $email, #[\SensitiveParameter] string $passwordHash, string $locale = 'en'): User
    {
        $statement = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, locale)
             VALUES (:name, :email, :password_hash, :locale)
             RETURNING ' . self::COLUMNS
        );

        try {
            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'locale' => $locale,
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::UNIQUE_VIOLATION)
                throw new EmailAlreadyTakenException($email, $exception);

            throw $exception;
        }

        return User::fromRow($statement->fetch());
    }

    /**
     * Every account with counts of its servers, for the admin page. Oldest account first.
     *
     * @return list<UserOverview>
     */
    public function overview(): array
    {
        $statement = $this->db->query(
            "SELECT u.id, u.name, u.email, u.role, u.avatar, u.created_at, u.last_login_at,
                    count(s.id) AS server_count,
                    count(s.id) FILTER (WHERE s.status = 'down' AND s.paused_at IS NULL) AS down_count,
                    count(s.id) FILTER (WHERE s.paused_at IS NOT NULL) AS paused_count
             FROM users u
             LEFT JOIN servers s ON s.user_id = u.id
             GROUP BY u.id
             ORDER BY u.created_at, u.id"
        );

        return array_map(UserOverview::fromRow(...), $statement->fetchAll());
    }

    /**
     * @return bool false when there is no such user
     */
    public function setRole(int $id, Role $role): bool
    {
        $statement = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
        $statement->execute(['id' => $id, 'role' => $role->value]);

        return $statement->rowCount() === 1;
    }

    public function setLocale(int $id, string $locale): void
    {
        $statement = $this->db->prepare('UPDATE users SET locale = :locale WHERE id = :id');
        $statement->execute(['id' => $id, 'locale' => $locale]);
    }

    /**
     * Sets (or with null removes) the profile picture's file name.
     */
    public function setAvatar(int $id, ?string $avatar): void
    {
        $statement = $this->db->prepare('UPDATE users SET avatar = :avatar WHERE id = :id');
        $statement->execute(['id' => $id, 'avatar' => $avatar]);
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
