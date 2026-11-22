<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class ErrorController extends AppController
{
    public function notFound(): void
    {
        $this->render('notFound', [
            'pageTitle' => 'Dictator | Error'
        ], 404);
    }
}