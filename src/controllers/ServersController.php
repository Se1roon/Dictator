<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/forms/ServerForm.php';
require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/repositories/CheckRepository.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/repositories/AlertSettingsRepository.php';
require_once dirname(__DIR__) . '/repositories/StatsRepository.php';
require_once dirname(__DIR__) . '/charts/ResponseChart.php';
require_once dirname(__DIR__) . '/maintenance/Cleanup.php';
require_once __DIR__ . '/IncidentsController.php';

/**
 * Adding, viewing, editing, pausing and deleting servers.
 *
 * Failed submits redirect back to the dialog's own URL (/servers/new, /servers/{id}/edit) with the
 * errors and values flashed, so refreshing a page never re-sends a form.
 */
final class ServersController extends AppController
{
    private const STATS_SECONDS = 30 * 86400;   ## ? Numbers on the Overview tab cover 30 days
    private const UPTIME_BARS = 60;             ## ? 60 bars of 12 hours = 30 days
    private const UPTIME_BAR_SECONDS = 12 * 3600;
    private const CHECKS_PER_PAGE = 20;
    private const CHECK_HISTORY_DAYS = Cleanup::KEEP_CHECKS_DAYS; ## ? Older checks are deleted by the cleanup job

    private readonly ServerRepository $servers;
    private readonly IncidentRepository $incidents;

    public function __construct()
    {
        $this->servers = ServerRepository::getInstance();
        $this->incidents = IncidentRepository::getInstance();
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

        Flash::set('success', t('servers.flash.added', ['name' => $server->name]));
        $this->redirect('/');
    }

    /**
     * GET /servers/{id}?range=24h: the Overview tab.
     */
    public function show(int $id): void
    {
        $this->renderOverview($id, editDialogOpen: false);
    }

    /**
     * GET /servers/{id}/edit: the Overview tab with the Edit dialog open.
     */
    public function edit(int $id): void
    {
        $this->renderOverview($id, editDialogOpen: true);
    }

    /**
     * GET /servers/{id}/incidents?range=30
     */
    public function showIncidents(int $id): void
    {
        $server = $this->findServerOrFail($id);

        $range = (int) $this->queryString('range');
        $range = array_key_exists($range, IncidentsController::RANGES) ? $range : 30;

        $incidents = $this->incidents->forServer($server->id, $server->userId, $range);
        $ids = array_map(static fn (Incident $incident): int => $incident->id, $incidents);

        $this->renderServerPage($server, 'incidents', [
            'incidents' => $incidents,
            'emails' => NotificationRepository::getInstance()->forIncidents($ids),
            'range' => $range,
            'ranges' => IncidentsController::RANGES,
        ]);
    }

    /**
     * GET /servers/{id}/checks?date=2026-11-28&result=down&page=2 (date in UTC, default today)
     */
    public function showChecks(int $id): void
    {
        $server = $this->findServerOrFail($id);
        $utc = new DateTimeZone('UTC');
        $today = new DateTimeImmutable('today', $utc);
        $oldest = $today->modify('-' . self::CHECK_HISTORY_DAYS . ' days');

        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $this->queryString('date'), $utc) ?: $today;
        $day = max($oldest, min($today, $day)); ## ? Days outside the stored history clamp to the nearest valid one

        $result = in_array($this->queryString('result'), ['up', 'down'], true) ? $this->queryString('result') : 'all';
        $isUp = match ($result) { 'up' => true, 'down' => false, default => null };

        $checks = CheckRepository::getInstance();
        $counts = $checks->countForDay($server->id, $day);
        $matching = match ($result) { 'up' => $counts['up'], 'down' => $counts['total'] - $counts['up'], default => $counts['total'] };
        $pageCount = max(1, (int) ceil($matching / self::CHECKS_PER_PAGE));
        $page = min($pageCount, max(1, (int) $this->queryString('page')));

        $this->renderServerPage($server, 'checks', [
            'day' => $day,
            'minDay' => $oldest->format('Y-m-d'),
            'maxDay' => $today->format('Y-m-d'),
            'result' => $result,
            'counts' => $counts,
            'checks' => $checks->pageForDay($server->id, $day, $isUp, self::CHECKS_PER_PAGE, ($page - 1) * self::CHECKS_PER_PAGE),
            'page' => $page,
            'pageCount' => $pageCount,
            'perPage' => self::CHECKS_PER_PAGE,
            'matching' => $matching,
        ]);
    }

    /**
     * POST /servers/{id}/alerts: the "Email alerts" switch on the Overview tab.
     */
    public function setAlerts(int $id): void
    {
        $server = $this->findServerOrFail($id);
        $this->requireValidCsrfToken('/servers/' . $id);

        $enabled = $this->postString('enabled') === '1';
        $this->servers->setAlertsEnabled($server->id, $server->userId, $enabled);
        $message = t($enabled ? 'servers.flash.alerts_on' : 'servers.flash.alerts_off');

        if ($this->wantsJson())
            $this->respondJson(['alertsEnabled' => $enabled, 'message' => $message]);

        Flash::set('success', $message);
        $this->redirect('/servers/' . $id);
    }

    /**
     * GET /servers/{id}/status: the server's current state as JSON, for the server page to stay
     * up to date without reloading (server-status.js). Always JSON, also for errors (401, 404).
     */
    public function status(int $id): void
    {
        $this->alwaysJson = true; ## ? Errors from the checks below (401, 404) answer in JSON too

        $server = $this->findServerOrFail($id);
        $ongoing = $this->incidents->ongoingForServer($server->id, $server->userId);

        $this->respondJson([
            'id' => $server->id,
            'status' => $server->displayStatus(),
            'statusLabel' => $server->statusLabel(long: true),
            'lastCheck' => [
                'at' => $server->lastCheckedAt?->format(DATE_ATOM),
                'summary' => $server->lastCheckSummary(),
                'failed' => $server->lastCheckFailed(),
                'responseMs' => $server->lastResponseMs,
                'responseText' => $server->lastResponseText(),
            ],
            'ongoingIncidentId' => $ongoing?->id,
        ]);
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

        Flash::set('success', t('servers.flash.saved'));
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

        Flash::set('success', t('servers.flash.deleted', ['name' => $server->name]));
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

        Flash::set('success', t($paused ? 'servers.flash.paused' : 'servers.flash.resumed'));
        $this->redirect('/servers/' . $id);
    }

    private function renderOverview(int $id, bool $editDialogOpen): void
    {
        $server = $this->findServerOrFail($id);
        $stats = StatsRepository::getInstance();

        $range = $this->queryString('range');
        $range = array_key_exists($range, ResponseChart::RANGES) ? $range : ResponseChart::DEFAULT_RANGE;
        $rangeConfig = ResponseChart::RANGES[$range];

        $latestIncident = $this->incidents->forServer($server->id, $server->userId, 30)[0] ?? null;

        $this->renderServerPage($server, 'overview', [
            'uptime' => $stats->uptimePercent($server->id, self::STATS_SECONDS),
            'summary' => $stats->incidentSummary($server->id, self::STATS_SECONDS),
            'range' => $range,
            'responseStats' => $stats->responseStats($server->id, $rangeConfig['seconds']),
            'chart' => ResponseChart::build(
                $stats->responseSeries($server->id, $rangeConfig['seconds'], $rangeConfig['bucket']),
                $range,
            ),
            'bars' => $stats->uptimeBars($server->id, self::UPTIME_BARS, self::UPTIME_BAR_SECONDS),
            'latestIncident' => $latestIncident,
            'latestIncidentEmails' => $latestIncident !== null
                ? NotificationRepository::getInstance()->forIncidents([$latestIncident->id])[$latestIncident->id] ?? []
                : [],
        ], $editDialogOpen);
    }

    /**
     * Renders the server page around one tab: heading, ongoing-incident banner, tabs, Edit dialog.
     */
    private function renderServerPage(Server $server, string $tab, array $tabData, bool $editDialogOpen = false): void
    {
        $failedSubmit = Flash::pullData(ServerForm::flashKey($server->id));
        $editForm = $failedSubmit !== null
            ? ServerForm::fromValues($failedSubmit['values'] ?? [], $failedSubmit['errors'] ?? [])
            : ServerForm::fromServer($server);

        $ongoingIncident = $this->incidents->ongoingForServer($server->id, $server->userId);
        $incidentEmails = $ongoingIncident !== null
            ? NotificationRepository::getInstance()->forIncidents([$ongoingIncident->id])
            : [];

        $page = $tab === 'overview' ? $server->name : $server->name . ' · ' . t('servers.tabs.' . $tab);

        $this->renderApp('servers/show', [
            'pageTitle' => t('app.page_title', ['page' => $page]),
            'activeNav' => 'overview',
            'breadcrumbs' => [t('nav.servers'), $server->name],
            'server' => $server,
            'tab' => $tab,
            'tabData' => $tabData,
            'ongoingIncident' => $ongoingIncident,
            'ongoingIncidentEmail' => $ongoingIncident !== null ? ($incidentEmails[$ongoingIncident->id]['down'] ?? null) : null,
            'alertSettings' => AlertSettingsRepository::getInstance()->forUser($server->userId),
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
