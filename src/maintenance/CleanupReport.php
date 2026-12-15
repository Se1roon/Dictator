<?php

declare(strict_types=1);

/**
 * The outcome of one cleanup run: how much each task removed (or would remove, for a dry run)
 * and which tasks failed.
 */
final readonly class CleanupReport
{
    /**
     * @param array<string, int> $removed task name => rows / files removed
     * @param array<string, string> $errors task name => what went wrong
     */
    public function __construct(
        public DateTimeImmutable $startedAt,
        public DateTimeImmutable $finishedAt,
        public bool $dryRun,
        public array $removed,
        public array $errors,
    ) {}

    public function isOk(): bool
    {
        return $this->errors === [];
    }

    public function total(): int
    {
        return array_sum($this->removed);
    }

    public function durationMs(): int
    {
        $seconds = (float) $this->finishedAt->format('U.u') - (float) $this->startedAt->format('U.u');

        return (int) round($seconds * 1000);
    }

    /**
     * One JSON line for the log: cleanup: {"time":"...","status":"ok","removed":{...},...}
     */
    public function logLine(): string
    {
        return 'cleanup: ' . json_encode([
            'time' => $this->finishedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            'status' => $this->isOk() ? 'ok' : 'failed',
            'dry_run' => $this->dryRun,
            'removed' => (object) $this->removed,
            'total' => $this->total(),
            'errors' => (object) $this->errors,
            'duration_ms' => $this->durationMs(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }
}
