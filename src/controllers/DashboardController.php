<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class DashboardController extends AppController
{
    public function index(): void
    {
        $this->requireAuth();

        $this->renderApp('dashboard', [
            'pageTitle' => 'Dictator | Overview',
            'activeNav' => 'overview',
            'breadcrumbs' => ['Overview'],
        ]);
    }
}
