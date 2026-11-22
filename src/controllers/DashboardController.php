<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class DashboardController extends AppController
{
    public function index(): void
    {
        $user = $this->requireAuth();

        $this->render('dashboard', [
            'pageTitle' => 'Dictator | Dashboard',
            'user' => $user,
        ]);
    }
}
