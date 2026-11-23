<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class AlertSettingsController extends AppController
{
    public function index(): void
    {
        $this->requireAuth();

        $this->renderApp('alertSettings', [
            'pageTitle' => 'Dictator | Alert settings',
            'activeNav' => 'alert-settings',
            'breadcrumbs' => ['Alert settings'],
        ]);
    }
}
