<?php

declare(strict_types=1);

require_once __DIR__ . '/Repository.php';
require_once dirname(__DIR__) . '/maintenance/CleanupReport.php';

/**
 * The cleanup job's runs (table cleanup_runs): written by bin/cleanup.php, the latest one is
 * shown on the admin Users page.
 */
final class CleanupRunRepository extends Repository
{
    public function record(CleanupReport $report): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO cleanup_runs (started_at, finished_at, status, removed, errors)
             VALUES (:started_at, :finished_at, :status, :removed, :errors)'
        );
        $statement->execute([
            'started_at' => $report->startedAt->format('Y-m-d H:i:s.uP'),
            'finished_at' => $report->finishedAt->format('Y-m-d H:i:s.uP'),
            'status' => $report->isOk() ? 'ok' : 'failed',
            'removed' => json_encode((object) $report->removed, JSON_THROW_ON_ERROR),
            'errors' => json_encode((object) $report->errors, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
    }

    /**
     * The most recent run, or null when the job hasn't run yet.
     */
    public function latest(): ?CleanupReport
    {
        $row = $this->db->query(
            'SELECT started_at, finished_at, removed, errors FROM cleanup_runs ORDER BY started_at DESC LIMIT 1'
        )->fetch();

        if ($row === false)
            return null;

        return new CleanupReport(
            new DateTimeImmutable($row['started_at']),
            new DateTimeImmutable($row['finished_at']),
            false,
            array_map('intval', json_decode($row['removed'], true, flags: JSON_THROW_ON_ERROR)),
            array_map('strval', json_decode($row['errors'], true, flags: JSON_THROW_ON_ERROR)),
        );
    }
}
