<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';

/**
 * Base of every repository: one shared instance per repository class (singleton), all of them
 * using the one shared database connection (Database::connection()).
 *
 *   $users = UserRepository::getInstance();
 *
 * The constructor is protected, so `new UserRepository()` outside the class throws an Error:
 * a request (or the worker) never ends up with several copies of the same repository.
 */
abstract class Repository
{
    /** @var array<class-string<Repository>, Repository> */
    private static array $instances = [];

    protected readonly PDO $db;

    protected function __construct()
    {
        $this->db = Database::connection();
    }

    public static function getInstance(): static
    {
        return self::$instances[static::class] ??= new static();
    }

    private function __clone() {}

    public function __wakeup(): never
    {
        throw new \LogicException('Repositories are singletons and cannot be unserialized.');
    }
}
