<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class IncidentsController extends AppController
{
    public function index(): void
    {
        $this->requireAuth();

        $this->renderApp('incidents', [
            'pageTitle' => 'Dictator | Incidents',
            'activeNav' => 'incidents',
            'breadcrumbs' => ['Incidents'],
        ]);
    }
}
