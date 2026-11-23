<?php

declare(strict_types=1);

/**
 * Turns every PHP error into an exception, logs it, and shows visitors a generic 500 page.
 * With APP_DEBUG=true the page also shows the error details (development only).
 */
final class ErrorHandler
{
    private const FATAL_ERRORS = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR;

    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    /**
     * Warnings and notices (e.g. an undefined variable) become exceptions, so bugs fail loudly
     * instead of producing half-broken pages.
     */
    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity))
            return false; ## ? Silenced with @ or not reported

        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public static function handleException(\Throwable $exception): void
    {
        error_log('Uncaught ' . $exception); ## ? Message, file, line and stack trace

        self::renderErrorPage($exception);
    }

    /**
     * Fatal errors (e.g. out of memory) skip the handlers above; PHP has already logged them.
     */
    public static function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error === null || !($error['type'] & self::FATAL_ERRORS))
            return;

        self::renderErrorPage(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
    }

    private static function renderErrorPage(\Throwable $exception): void
    {
        if (PHP_SAPI === 'cli')
            return; ## ? Command-line scripts: the log line above is enough

        while (ob_get_level() > 0)
            ob_end_clean(); ## ? Drop any half-rendered page

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store');
        }

        $debug = self::$debug;
        require dirname(__DIR__) . '/views/serverError.html.php';
    }
}
