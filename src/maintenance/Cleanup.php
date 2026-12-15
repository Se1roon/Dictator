<?php

declare(strict_types=1);

require_once __DIR__ . '/CleanupTask.php';
require_once __DIR__ . '/CleanupReport.php';
require_once __DIR__ . '/DeleteExpiredRows.php';
require_once __DIR__ . '/DeleteUnusedAvatars.php';
require_once dirname(__DIR__) . '/uploads/AvatarStorage.php';

/**
 * The cleanup job (bin/cleanup.php, run daily by the cron container): removes data that has
 * expired or that nothing uses any more, so tables and the uploads folder don't grow forever.
 *
 * Nothing the app shows depends on this having run: every query already ignores expired rows
 * (an old remember-me token can't sign anyone in, whether or not it's deleted yet). The job only
 * takes them away, which also limits how much personal data is kept (IP addresses, email bodies).
 *
 * Each task runs on its own: one that fails is reported, and the others still run.
 */
final class Cleanup
{
    ## ? How long things are kept. The check history pages offer exactly this much (ServersController).
    public const KEEP_CHECKS_DAYS = 90;
    public const KEEP_ACCOUNT_EMAILS_DAYS = 30;
    public const KEEP_RUNS_DAYS = 90;

    /**
     * @param list<CleanupTask> $tasks
     * @param Closure(string): void $log one line per task
     */
    public function __construct(
        private readonly array $tasks,
        private readonly Closure $log,
    ) {}

    /**
     * What the job removes, oldest data first. Each condition matches only rows nothing needs:
     *
     *   checks                    older than 90 days (the longest history the app shows)
     *   login_attempts            older than a day (the sign-in limits look at the last 15 minutes)
     *   password_reset_requests   older than a day (the reset limits look at the last hour)
     *   password_resets           expired more than a day ago (links work for 60 minutes)
     *   remember_tokens           expired ("Keep me signed in" lasts 30 days)
     *   account_emails            sent or failed more than 30 days ago, not part of an incident
     *                             (test, welcome, password emails); incident emails stay with their incident
     *   cleanup_runs              older than 90 days (the job's own log)
     *   avatar_files              profile pictures no account uses, older than an hour
     *
     * @return list<CleanupTask>
     */
    public static function standardTasks(PDO $db, AvatarStorage $avatars): array
    {
        return [
            new DeleteExpiredRows($db, 'checks', 'checks',
                "checked_at < now() - interval '" . self::KEEP_CHECKS_DAYS . " days'"),
            new DeleteExpiredRows($db, 'login_attempts', 'login_attempts',
                "attempted_at < now() - interval '1 day'"),
            new DeleteExpiredRows($db, 'password_reset_requests', 'password_reset_requests',
                "requested_at < now() - interval '1 day'"),
            new DeleteExpiredRows($db, 'password_resets', 'password_resets',
                "expires_at < now() - interval '1 day'"),
            new DeleteExpiredRows($db, 'remember_tokens', 'remember_tokens',
                'expires_at <= now()'),
            new DeleteExpiredRows($db, 'account_emails', 'notifications',
                "incident_id IS NULL AND status <> 'pending' AND created_at < now() - interval '" . self::KEEP_ACCOUNT_EMAILS_DAYS . " days'"),
            new DeleteExpiredRows($db, 'cleanup_runs', 'cleanup_runs',
                "started_at < now() - interval '" . self::KEEP_RUNS_DAYS . " days'"),
            new DeleteUnusedAvatars($avatars, static fn (): array =>
                $db->query('SELECT avatar FROM users WHERE avatar IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN)),
        ];
    }

    /**
     * Runs every task. With $dryRun nothing is removed; the report says how much would be.
     */
    public function run(bool $dryRun = false): CleanupReport
    {
        $startedAt = new DateTimeImmutable();
        $removed = [];
        $errors = [];

        foreach ($this->tasks as $task) {
            try {
                $count = $dryRun ? $task->count() : $task->run();
                $removed[$task->name()] = $count;
                ($this->log)(sprintf('%-24s %s %d', $task->name(), $dryRun ? 'would remove' : 'removed', $count));
            } catch (\Throwable $exception) {
                $errors[$task->name()] = $exception->getMessage();
                ($this->log)(sprintf('%-24s FAILED: %s', $task->name(), $exception->getMessage()));
            }
        }

        return new CleanupReport($startedAt, new DateTimeImmutable(), $dryRun, $removed, $errors);
    }
}
