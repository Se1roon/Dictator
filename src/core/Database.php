<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    /**
     * Returns the shared PDO connection, opening it on first use.
     */
    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                self::env('DB_HOST'),
                self::env('DB_PORT', '5432'),
                self::env('DB_NAME'),
            );

            self::$connection = new PDO($dsn, self::env('DB_USER'), self::env('DB_PASSWORD'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false, ## ? Real server-side prepared statements
            ]);
        }

        return self::$connection;
    }

    private static function env(string $name, ?string $default = null): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            if ($default !== null)
                return $default;

            throw new \RuntimeException('Missing environment variable: ' . $name);
        }

        return $value;
    }
}
