<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/forms/ServerForm.php';
require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';

final class DashboardController extends AppController
{
    public function index(): void
    {
        $this->renderOverview(addDialogOpen: false);
    }

    /**
     * GET /servers/new: the overview with the Add server dialog open. Used without JavaScript,
     * and after a failed submit (ServersController::store redirects here with the errors).
     */
    public function newServer(): void
    {
        $this->renderOverview(addDialogOpen: true);
    }

    private function renderOverview(bool $addDialogOpen): void
    {
        $user = $this->requireAuth();

        $failedSubmit = Flash::pullData(ServerForm::flashKey(null));
        $addForm = $failedSubmit !== null
            ? ServerForm::fromValues($failedSubmit['values'] ?? [], $failedSubmit['errors'] ?? [])
            : ServerForm::blank();

        $this->renderApp('dashboard', [
            'pageTitle' => 'Dictator | Overview',
            'activeNav' => 'overview',
            'breadcrumbs' => ['Overview'],
            'servers' => (new ServerRepository())->allForUser($user->id),
            'ongoingIncidents' => (new IncidentRepository())->ongoingForUser($user->id),
            'addForm' => $addForm,
            'addDialogOpen' => $addDialogOpen,
        ]);
    }
}
