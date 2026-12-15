<?php

declare(strict_types=1);

/**
 * Development only: demo data in the running database (src/demo/DemoData.php).
 *
 *   docker compose exec php php bin/seed-demo.php --accounts         # the two demo accounts (admin + user) with their servers
 *   docker compose exec php php bin/seed-demo.php you@example.com    # three demo servers for your own account
 *
 * Demo servers get 30 days of history (a check every minute, past outages with their incidents and
 * emails). Running it again replaces them (names starting with "Demo · "); with --accounts the demo
 * accounts are recreated too. The servers point at the test server, so the worker keeps checking them.
 *
 * The same data, as a file to import into an empty database: database/dictator.sql (bin/export-sql.php).
 */

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';
require_once dirname(__DIR__) . '/src/demo/DemoData.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

ErrorHandler::register(debug: false);

$argument = $argv[1] ?? '';

if ($argument === '' || count($argv) > 2) {
    fwrite(STDERR, "Usage: php bin/seed-demo.php --accounts | <account email>\n");
    exit(1);
}

$demo = new DemoData();

if ($argument === '--accounts') {
    foreach ($demo->seedAll() as $line)
        echo $line, "\n";

    printf("Done. Sign in at https://localhost:8443 as %s or %s (passwords: README, \"Konta demonstracyjne\").\n",
        DemoData::ADMIN['email'], DemoData::USER['email']);
    exit(0);
}

$user = UserRepository::getInstance()->findByEmail($argument);

if ($user === null) {
    fwrite(STDERR, "No account with the email $argument. Register it first.\n");
    exit(1);
}

foreach ($demo->addServers($user->id) as $line)
    echo $line, "\n";

echo "Done. Open https://localhost:8443 and sign in as {$user->email}.\n";
