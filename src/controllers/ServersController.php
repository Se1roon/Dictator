<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/forms/ServerForm.php';
require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/repositories/CheckRepository.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/repositories/AlertSettingsRepository.php';

/**
 * Adding, viewing, editing, pausing and deleting servers.
 *
 * Failed submits redirect back to the dialog's own URL (/servers/new, /servers/{id}/edit) with the
 * errors and values flashed, so refreshing a page never re-sends a form.
 */
final class ServersController extends AppController
{
    private readonly ServerRepository $servers;
    private readonly IncidentRepository $incidents;

    public function __construct()
    {
        $this->servers = new ServerRepository();
        $this->incidents = new IncidentRepository();
    }

    public function store(): void
    {
        $user = $this->requireAuth();
        $this->requireValidCsrfToken('/servers/new');

        $form = $this->formFromPost();

        if (!$form->validate()) {
            Flash::setData(ServerForm::flashKey(null), ['values' => $form->values(), 'errors' => $form->errors]);
            $this->redirect('/servers/new');
        }

        $server = $this->servers->create(
            $user->id,
            $form->name,
            $form->protocol,
            $form->endpoint,
            (int) $form->interval,
            $form->alertsEnabled,
        );

        Flash::set('success', '“' . $server->name . '” was added.');
        $this->redirect('/');
    }

    public function show(int $id): void
    {
        $this->renderServer($id, editDialogOpen: false);
    }

    /**
     * GET /servers/{id}/edit: the server page with the Edit dialog open.
     */
    public function edit(int $id): void
    {
        $this->renderServer($id, editDialogOpen: true);
    }

    public function update(int $id): void
    {
        $server = $this->findServerOrFail($id);
        $this->requireValidCsrfToken('/servers/' . $id . '/edit');

        $form = $this->formFromPost();

        if (!$form->validate()) {
            Flash::setData(ServerForm::flashKey($id), ['values' => $form->values(), 'errors' => $form->errors]);
            $this->redirect('/servers/' . $id . '/edit');
        }

        $targetChanged = $form->endpoint !== $server->endpoint || $form->protocol !== $server->protocol;

        $this->inTransaction(function () use ($server, $form, $targetChanged): void {
            $this->servers->update(
                $server->id,
                $server->userId,
                $form->name,
                $form->protocol,
                $form->endpoint,
                (int) $form->interval,
                $form->alertsEnabled,
                $targetChanged,
            );

            if ($targetChanged) ## ? An outage of the old address doesn't continue on the new one
                $this->incidents->close($server->id, 'endpoint_changed');
        });

        Flash::set('success', 'Changes saved.');
        $this->redirect('/servers/' . $id);
    }

    public function pause(int $id): void
    {
        $this->setPaused($id, paused: true);
    }

    public function resume(int $id): void
    {
        $this->setPaused($id, paused: false);
    }

    public function destroy(int $id): void
    {
        $server = $this->findServerOrFail($id);
        $this->requireValidCsrfToken('/servers/' . $id);

        $this->servers->delete($server->id, $server->userId);

        Flash::set('success', '“' . $server->name . '” was deleted.');
        $this->redirect('/');
    }

    private function setPaused(int $id, bool $paused): void
    {
        $server = $this->findServerOrFail($id);
        $this->requireValidCsrfToken('/servers/' . $id);

        $this->inTransaction(function () use ($server, $paused): void {
            $this->servers->setPaused($server->id, $server->userId, $paused);

            if ($paused) ## ? A paused server isn't watched, so its outage can't be followed any more
                $this->incidents->close($server->id, 'paused');
        });

        Flash::set('success', $paused ? 'Monitoring paused.' : 'Monitoring resumed.');
        $this->redirect('/servers/' . $id);
    }

    private function renderServer(int $id, bool $editDialogOpen): void
    {
        $server = $this->findServerOrFail($id);

        $failedSubmit = Flash::pullData(ServerForm::flashKey($id));
        $editForm = $failedSubmit !== null
            ? ServerForm::fromValues($failedSubmit['values'] ?? [], $failedSubmit['errors'] ?? [])
            : ServerForm::fromServer($server);

        $ongoingIncident = $this->incidents->ongoingForServer($server->id, $server->userId);
        $incidentEmails = $ongoingIncident !== null
            ? (new NotificationRepository())->forIncidents([$ongoingIncident->id])
            : [];

        $this->renderApp('servers/show', [
            'pageTitle' => 'Dictator | ' . $server->name,
            'activeNav' => 'overview',
            'breadcrumbs' => ['Servers', $server->name],
            'server' => $server,
            'latestChecks' => (new CheckRepository())->latestForServer($server->id, 10),
            'ongoingIncident' => $ongoingIncident,
            'ongoingIncidentEmail' => $ongoingIncident !== null ? ($incidentEmails[$ongoingIncident->id]['down'] ?? null) : null,
            'alertSettings' => (new AlertSettingsRepository())->forUser($server->userId),
            'editForm' => $editForm,
            'editDialogOpen' => $editDialogOpen || $failedSubmit !== null,
        ]);
    }

    /**
     * The signed-in user's server, or the 404 page (also for other users' servers).
     */
    private function findServerOrFail(int $id): Server
    {
        $user = $this->requireAuth();

        return $this->servers->findForUser($id, $user->id) ?? $this->abortNotFound();
    }

    private function inTransaction(callable $work): void
    {
        $db = Database::connection();
        $db->beginTransaction();

        try {
            $work();
            $db->commit();
        } catch (\Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    private function formFromPost(): ServerForm
    {
        return ServerForm::fromInput([
            'name' => $this->postString('name'),
            'protocol' => $this->postString('protocol'),
            'endpoint' => $this->postString('endpoint'),
            'interval' => $this->postString('interval'),
            'alerts' => $this->postString('alerts') === '1',
        ]);
    }
}
