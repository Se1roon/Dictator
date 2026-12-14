<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class ErrorController extends AppController
{
    public function notFound(): void
    {
        $this->renderAuth('clientError', self::NOT_FOUND_PAGE, 404);
    }

    /**
     * The path exists, but not for this method (e.g. GET on a form's POST-only address).
     *
     * @param list<string> $allowedMethods
     */
    public function methodNotAllowed(array $allowedMethods): void
    {
        header('Allow: ' . implode(', ', $allowedMethods));

        $this->renderAuth('clientError', [
            'pageTitle' => 'Dictator | Error',
            'code' => 405,
            'heading' => 'This page can’t be opened like this.',
            'message' => 'The address exists, but not for this kind of request. Go back and use the page’s buttons and forms instead.',
        ], 405);
    }
}
