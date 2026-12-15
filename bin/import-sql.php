<?php

declare(strict_types=1);

/**
 * Replaces the app's database with database/dictator.sql (schema + demo data):
 *
 *   docker compose exec php php bin/import-sql.php --replace
 *
 * The file has to go into an EMPTY database, and the app's database never is (the php container
 * applies the migrations when it starts). So this drops the database, creates it again empty and
 * imports the file with psql, in one transaction. Everything that was in it is lost; that's what
 * --replace confirms. The worker loses its connection and restarts by itself.
 *
 * Another file:   php bin/import-sql.php --replace path/to/file.sql
 */

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

ErrorHandler::register(debug: false);

$arguments = array_slice($argv, 1);
$replace = in_array('--replace', $arguments, true);
$files = array_values(array_filter($arguments, static fn (string $a): bool => !str_starts_with($a, '--')));
$file = $files[0] ?? dirname(__DIR__) . '/database/dictator.sql';

$env = static function (string $name, ?string $default = null): string {
    $value = getenv($name);

    if ($value === false || $value === '') {
        if ($default === null)
            throw new RuntimeException('Missing environment variable: ' . $name);

        return $default;
    }

    return $value;
};

[$host, $port, $user, $password, $database] = [$env('DB_HOST'), $env('DB_PORT', '5432'), $env('DB_USER'), $env('DB_PASSWORD'), $env('DB_NAME')];

if (!is_file($file)) {
    fwrite(STDERR, "No such file: $file\n");
    exit(1);
}

if (!preg_match('/^[a-z_][a-z0-9_]*$/', $database)) {
    fwrite(STDERR, "Unexpected database name: $database\n");
    exit(1);
}

$server = new PDO("pgsql:host=$host;port=$port;dbname=postgres", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

if (!$replace) {
    $exists = $server->prepare('SELECT 1 FROM pg_database WHERE datname = :name');
    $exists->execute(['name' => $database]);

    fwrite(STDERR, "This replaces the database \"$database\" with " . basename($file) . ".\n");

    if ($exists->fetchColumn()) {
        $current = new PDO("pgsql:host=$host;port=$port;dbname=$database", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $hasUsers = (bool) $current->query("SELECT to_regclass('public.users') IS NOT NULL")->fetchColumn();
        $count = $hasUsers ? (int) $current->query('SELECT count(*) FROM users')->fetchColumn() : 0;
        fwrite(STDERR, "Everything in it is deleted, including its $count account(s).\n");
    }

    fwrite(STDERR, "Run again with --replace to go ahead: php bin/import-sql.php --replace\n");
    exit(1);
}

echo "Recreating the database \"$database\" (empty)...\n";
$server->exec("DROP DATABASE IF EXISTS \"$database\" WITH (FORCE)");
$server->exec("CREATE DATABASE \"$database\" ENCODING 'UTF8' TEMPLATE template0");

echo 'Importing ' . basename($file) . "...\n";

$process = proc_open(
    ['psql', '--host', $host, '--port', $port, '--username', $user, '--dbname', $database,
     '--single-transaction', '--set', 'ON_ERROR_STOP=1', '--quiet', '--output', '/dev/null', '--file', $file],
    [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    null,
    ['PGPASSWORD' => $password, 'PATH' => getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin'],
);

if (!is_resource($process)) {
    fwrite(STDERR, "Could not start psql.\n");
    exit(1);
}

stream_get_contents($pipes[1]);
$errors = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);

if (proc_close($process) !== 0) {
    fwrite(STDERR, "Import failed (nothing was imported):\n" . trim((string) $errors) . "\n");
    exit(1);
}

$imported = new PDO("pgsql:host=$host;port=$port;dbname=$database", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$counts = $imported->query(
    'SELECT (SELECT count(*) FROM users) AS users, (SELECT count(*) FROM servers) AS servers,
            (SELECT count(*) FROM checks) AS checks, (SELECT count(*) FROM incidents) AS incidents'
)->fetch(PDO::FETCH_ASSOC);

printf("Done: %d accounts, %d servers, %s checks, %d incidents.\n",
    $counts['users'], $counts['servers'], number_format((int) $counts['checks']), $counts['incidents']);
echo "Sign in with the demo accounts from the README (\"Konta demonstracyjne\").\n";
