<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';
require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/repositories/AlertSettingsRepository.php';

final class IncidentsController extends AppController
{
    /** Days => label, for the "Last 30 days" selector */
    public const RANGES = [
        1 => 'Last 24 hours',
        7 => 'Last 7 days',
        30 => 'Last 30 days',
        90 => 'Last 90 days',
    ];

    private const DEFAULT_RANGE = 30;
    private const LIST_LIMIT = 100;
    private const SEARCH_MAX_LENGTH = 100;

    /**
     * GET /incidents?range=30&server=12&q=timeout
     */
    public function index(): void
    {
        $user = $this->requireAuth();
        $incidents = IncidentRepository::getInstance();
        $servers = ServerRepository::getInstance()->allForUser($user->id);

        $range = (int) $this->queryString('range');
        $range = array_key_exists($range, self::RANGES) ? $range : self::DEFAULT_RANGE;

        ## ? Only the user's own servers can be filtered on; anything else means "all servers"
        $serverId = (int) $this->queryString('server');
        $serverIds = array_map(static fn (Server $server): int => $server->id, $servers);
        $serverId = in_array($serverId, $serverIds, true) ? $serverId : null;

        $search = trim($this->queryString('q'));
        $search = mb_check_encoding($search, 'UTF-8') ? mb_substr($search, 0, self::SEARCH_MAX_LENGTH) : '';

        $ongoing = $incidents->ongoingForUser($user->id);
        $closed = $incidents->closedForUser($user->id, $range, $serverId, $search, self::LIST_LIMIT);

        $incidentIds = array_map(static fn (Incident $incident): int => $incident->id, [...$ongoing, ...$closed]);

        $this->renderApp('incidents', [
            'pageTitle' => 'Dictator | Incidents',
            'activeNav' => 'incidents',
            'breadcrumbs' => ['Incidents'],
            'ongoing' => $ongoing,
            'closed' => $closed,
            'closedLimitReached' => count($closed) === self::LIST_LIMIT,
            'emails' => NotificationRepository::getInstance()->forIncidents($incidentIds),
            'alertSettings' => AlertSettingsRepository::getInstance()->forUser($user->id),
            'servers' => $servers,
            'coveredCount' => count(array_filter($servers, static fn (Server $server): bool => $server->alertsEnabled)),
            'filters' => ['range' => $range, 'server' => $serverId, 'q' => $search],
            'ranges' => self::RANGES,
        ]);
    }
}
