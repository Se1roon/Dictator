<?php

declare(strict_types=1);

/**
 * The daily cleanup job (src/maintenance/Cleanup.php): removes expired rows and unused files.
 * The cron container runs it every day at 03:15 UTC (docker/cron/crontab). By hand:
 *
 *   docker compose exec php php bin/cleanup.php             # clean up now
 *   docker compose exec php php bin/cleanup.php --dry-run   # only count what would be removed
 *
 * Safe to run again at any time: a second run finds nothing left to remove. Two runs never
 * overlap (a database lock); the second one just reports that the first is still busy.
 *
 * Output: a line per task, then one JSON line ("cleanup: {...}") for the log. Each real run is
 * also saved to the cleanup_runs table. Exit code 0 when every task succeeded, 1 otherwise.
 */

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';
require_once dirname(__DIR__) . '/src/core/Database.php';
require_once dirname(__DIR__) . '/src/maintenance/Cleanup.php';
require_once dirname(__DIR__) . '/src/repositories/CleanupRunRepository.php';
require_once dirname(__DIR__) . '/src/uploads/AvatarStorage.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

ErrorHandler::register(debug: false);

const CLEANUP_LOCK_KEY = 4207562; ## ? Any fixed number (the migrator uses 4207561)

$arguments = array_slice($argv, 1);
$unknown = array_diff($arguments, ['--dry-run', '--help', '-h']);

if ($unknown !== [] || array_intersect($arguments, ['--help', '-h']) !== []) {
    fwrite($unknown !== [] ? STDERR : STDOUT, "Usage: php bin/cleanup.php [--dry-run]\n"
        . "  Removes expired rows and unused files (see src/maintenance/Cleanup.php).\n"
        . "  --dry-run  only count what would be removed\n");
    exit($unknown !== [] ? 2 : 0);
}

$dryRun = in_array('--dry-run', $arguments, true);
$db = Database::connection();

## ? Held until this process ends, so a run started while another is still going simply stops
if (!$db->query('SELECT pg_try_advisory_lock(' . CLEANUP_LOCK_KEY . ')')->fetchColumn()) {
    echo "Another cleanup is still running; nothing to do.\n";
    echo 'cleanup: ' . json_encode(['time' => gmdate('Y-m-d\TH:i:s\Z'), 'status' => 'skipped', 'reason' => 'already running']) . "\n";
    exit(0);
}

$cleanup = new Cleanup(
    Cleanup::standardTasks($db, new AvatarStorage()),
    static function (string $line): void {
        echo $line, "\n";
    },
);

echo ($dryRun ? 'Cleanup (dry run, nothing is removed)' : 'Cleanup') . ' started ' . gmdate('Y-m-d H:i:s') . " UTC\n";

$report = $cleanup->run($dryRun);

if (!$dryRun)
    CleanupRunRepository::getInstance()->record($report);

echo sprintf("%s: %d in total, %d ms\n", $dryRun ? 'Would remove' : 'Removed', $report->total(), $report->durationMs());
echo $report->logLine(), "\n";

exit($report->isOk() ? 0 : 1);
