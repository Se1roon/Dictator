<?php

declare(strict_types=1);

/**
 * Check worker: checks every active server at its interval, saves the results, opens and closes
 * incidents, and sends the alert emails.
 * Runs in the "worker" Docker service. After changing PHP code, restart it:
 *   docker compose restart worker
 */

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';
require_once dirname(__DIR__) . '/src/core/Database.php';
require_once dirname(__DIR__) . '/src/monitoring/Monitor.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

ErrorHandler::register(debug: false); ## ? Warnings become exceptions; crashes are logged and Docker restarts us

$log = static function (string $message): void {
    fwrite(STDOUT, '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $message . PHP_EOL);
};

$db = Database::connection();

$log('Worker started.');

(new Monitor(
    $db,
    ServerRepository::getInstance(),
    CheckRepository::getInstance(),
    IncidentRepository::getInstance(),
    AlertSettingsRepository::getInstance(),
    NotificationRepository::getInstance(),
    SmtpMailer::fromEnvironment(),
    AlertEmails::fromEnvironment(),
    $log,
))->run();
