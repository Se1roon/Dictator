<?php

declare(strict_types=1);

/**
 * Applies pending database migrations. Runs automatically when the php container starts.
 * Manually: docker compose exec php php bin/migrate.php
 */

require_once dirname(__DIR__) . '/src/core/Database.php';
require_once dirname(__DIR__) . '/src/core/Migrator.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

try {
    $migrator = new Migrator(Database::connection(), dirname(__DIR__) . '/migrations');

    $applied = $migrator->migrate(static function (string $version): void {
        echo 'Applied ' . $version . PHP_EOL;
    });

    echo $applied === []
        ? 'Database is up to date.' . PHP_EOL
        : 'Done: ' . count($applied) . ' migration(s) applied.' . PHP_EOL;
} catch (\Throwable $exception) {
    fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
