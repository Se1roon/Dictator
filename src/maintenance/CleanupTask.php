<?php

declare(strict_types=1);

/**
 * One kind of data the cleanup job removes (see Cleanup). Every task must be safe to run again:
 * a second run right after the first finds nothing left and removes nothing.
 */
interface CleanupTask
{
    /**
     * Short name for logs and the cleanup_runs table, e.g. "login_attempts".
     */
    public function name(): string;

    /**
     * How many rows / files would be removed now (for --dry-run). Changes nothing.
     */
    public function count(): int;

    /**
     * Removes them and returns how many were removed.
     */
    public function run(): int;
}
