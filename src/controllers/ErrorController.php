<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class ErrorController extends AppController
{
    public function notFound(): void
    {
        $this->renderAuth('clientError', self::errorPage(404, 'not_found'), 404);
    }

    /**
     * The path exists, but not for this method (e.g. GET on a form's POST-only address).
     *
     * @param list<string> $allowedMethods
     */
    public function methodNotAllowed(array $allowedMethods): void
    {
        header('Allow: ' . implode(', ', $allowedMethods));

        $this->renderAuth('clientError', self::errorPage(405, 'method_not_allowed'), 405);
    }
}
