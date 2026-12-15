<?php

declare(strict_types=1);

require_once __DIR__ . '/CleanupTask.php';

/**
 * Deletes the rows of a table that match a condition, e.g. checks older than 90 days.
 *
 * Deletes in batches, each in its own short transaction, so a large first run never locks
 * the table for long while the worker keeps writing checks. If a run is interrupted, the rows
 * deleted so far stay deleted and the next run carries on.
 *
 * $table and $condition are SQL written in Cleanup::standardTasks(), never user input.
 */
final class DeleteExpiredRows implements CleanupTask
{
    private const BATCH_SIZE = 5000;

    public function __construct(
        private readonly PDO $db,
        private readonly string $name,
        private readonly string $table,
        private readonly string $condition,
    ) {}

    public function name(): string
    {
        return $this->name;
    }

    public function count(): int
    {
        return (int) $this->db->query("SELECT count(*) FROM {$this->table} WHERE {$this->condition}")->fetchColumn();
    }

    public function run(): int
    {
        ## ? ctid: the row's physical address, so this works for tables with any primary key (or none)
        $statement = $this->db->prepare(
            "DELETE FROM {$this->table}
             WHERE ctid = ANY (ARRAY(SELECT ctid FROM {$this->table} WHERE {$this->condition} LIMIT :batch))"
        );

        $deleted = 0;

        do {
            $statement->execute(['batch' => self::BATCH_SIZE]);
            $batch = $statement->rowCount();
            $deleted += $batch;
        } while ($batch === self::BATCH_SIZE);

        return $deleted;
    }
}
