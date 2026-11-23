<?php

declare(strict_types=1);

/**
 * Applies the SQL files in migrations/ that haven't been applied yet, in file name order.
 *
 * - File names: NNNN_description.sql (e.g. 0004_create_servers.sql).
 * - Each file runs in its own transaction, so a failing file changes nothing.
 *   Don't put BEGIN/COMMIT in the files.
 * - Applied files are recorded in schema_migrations. Never edit a file once it's applied
 *   anywhere; add a new one instead.
 */
final class Migrator
{
    private const FILE_NAME_PATTERN = '/^\d{4}_[a-z0-9_]+\.sql$/';

    private const LOCK_KEY = 4207561; ## ? Any fixed number; stops two runs migrating at the same time

    public function __construct(
        private readonly PDO $db,
        private readonly string $directory,
    ) {}

    /**
     * @param callable(string): void|null $onApplied called with each version after it's applied
     * @return list<string> versions applied in this run
     */
    public function migrate(?callable $onApplied = null): array
    {
        $this->db->exec('SELECT pg_advisory_lock(' . self::LOCK_KEY . ')');

        try {
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS schema_migrations (
                    version    VARCHAR(255) PRIMARY KEY,
                    applied_at TIMESTAMPTZ  NOT NULL DEFAULT now()
                )'
            );

            $alreadyApplied = array_flip(
                $this->db->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN)
            );

            $applied = [];

            foreach ($this->migrationFiles() as $file) {
                $version = basename($file, '.sql');

                if (isset($alreadyApplied[$version]))
                    continue;

                $this->apply($version, $file);
                $applied[] = $version;

                if ($onApplied !== null)
                    $onApplied($version);
            }

            return $applied;
        } finally {
            $this->db->exec('SELECT pg_advisory_unlock(' . self::LOCK_KEY . ')');
        }
    }

    private function apply(string $version, string $file): void
    {
        $sql = file_get_contents($file);

        if ($sql === false)
            throw new \RuntimeException('Cannot read migration file: ' . $file);

        $this->db->beginTransaction();

        try {
            $this->db->exec($sql); ## ? exec() runs every statement in the file

            $statement = $this->db->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
            $statement->execute(['version' => $version]);

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();

            throw new \RuntimeException(
                'Migration ' . $version . ' failed: ' . $exception->getMessage(),
                0,
                $exception,
            );
        }
    }

    /**
     * @return list<string> paths, sorted by file name
     */
    private function migrationFiles(): array
    {
        $files = glob($this->directory . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            if (!preg_match(self::FILE_NAME_PATTERN, basename($file)))
                throw new \RuntimeException('Invalid migration file name (expected NNNN_description.sql): ' . basename($file));
        }

        return $files;
    }
}
