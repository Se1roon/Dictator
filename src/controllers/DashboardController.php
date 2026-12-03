<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/forms/ServerForm.php';
require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/repositories/AlertSettingsRepository.php';
require_once dirname(__DIR__) . '/repositories/StatsRepository.php';
require_once dirname(__DIR__) . '/charts/Sparkline.php';

/**
 * The overview: stats, the servers table (with uptime bars and sparklines), recent activity.
 * GET /?range=30d&filter=down&q=api — all optional.
 */
final class DashboardController extends AppController
{
    /** Range key => label, length, number of uptime bars and the length of one bar */
    public const RANGES = [
        '24h' => ['label' => 'Last 24 hours', 'short' => '24 hours', 'seconds' => 86400, 'bars' => 24, 'bar' => 3600],
        '7d' => ['label' => 'Last 7 days', 'short' => '7 days', 'seconds' => 604800, 'bars' => 28, 'bar' => 21600],
        '30d' => ['label' => 'Last 30 days', 'short' => '30 days', 'seconds' => 2592000, 'bars' => 30, 'bar' => 86400],
    ];

    private const DEFAULT_RANGE = '30d';
    private const SPARKLINE_POINTS = 24;  ## ? Hourly averages over the last 24 hours
    private const SPARKLINE_SECONDS = 3600;
    private const RECENT_ACTIVITY = 3;
    private const SEARCH_MAX_LENGTH = 100;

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

        $range = $this->queryString('range');
        $range = array_key_exists($range, self::RANGES) ? $range : self::DEFAULT_RANGE;
        $filter = $this->queryString('filter') === 'down' ? 'down' : 'all';
        $search = trim($this->queryString('q'));
        $search = mb_check_encoding($search, 'UTF-8') ? mb_substr($search, 0, self::SEARCH_MAX_LENGTH) : '';

        $servers = ServerRepository::getInstance()->allForUser($user->id);
        $incidents = IncidentRepository::getInstance();
        $stats = StatsRepository::getInstance();

        $config = self::RANGES[$range];
        $periods = $stats->periodsByServer($user->id, $config['bars'], $config['bar']);
        $sparklines = $stats->periodsByServer($user->id, self::SPARKLINE_POINTS, self::SPARKLINE_SECONDS);

        $rows = [];
        foreach ($servers as $server) {
            $bars = $periods[$server->id] ?? array_fill(0, $config['bars'], ['total' => 0, 'up' => 0, 'average' => null]);
            $total = array_sum(array_column($bars, 'total'));

            $rows[] = [
                'server' => $server,
                'bars' => $bars,
                'uptime' => $total > 0 ? 100 * array_sum(array_column($bars, 'up')) / $total : null,
                'sparkline' => Sparkline::path(array_column($sparklines[$server->id] ?? [], 'average')),
            ];
        }

        $ongoingIncidents = $incidents->ongoingForUser($user->id);
        $incidentIds = array_map(static fn (Incident $incident): int => $incident->id, $ongoingIncidents);

        $this->renderApp('dashboard', [
            'pageTitle' => 'Dictator | Overview',
            'activeNav' => 'overview',
            'breadcrumbs' => ['Overview'],
            'servers' => $servers,
            'rows' => self::filterRows($rows, $filter, $search),
            'totals' => self::totals($rows),
            'range' => $range,
            'ranges' => self::RANGES,
            'filter' => $filter,
            'search' => $search,
            'ongoingIncidents' => $ongoingIncidents,
            'incidentEmails' => NotificationRepository::getInstance()->forIncidents($incidentIds),
            'recentActivity' => $incidents->recentForUser($user->id, self::RECENT_ACTIVITY),
            'alertSettings' => AlertSettingsRepository::getInstance()->forUser($user->id),
            'addForm' => $addForm,
            'addDialogOpen' => $addDialogOpen,
        ]);
    }

    /**
     * "Down" shows only servers that are down; the search matches the name or the endpoint.
     */
    private static function filterRows(array $rows, string $filter, string $search): array
    {
        return array_values(array_filter($rows, static function (array $row) use ($filter, $search): bool {
            $server = $row['server'];

            if ($filter === 'down' && $server->displayStatus() !== 'down')
                return false;

            return $search === ''
                || mb_stripos($server->name, $search) !== false
                || mb_stripos($server->endpoint, $search) !== false;
        }));
    }

    /**
     * Numbers for the four cards at the top (over all servers, not just the filtered ones).
     *
     * @return array{count: int, byStatus: array<string, int>, averageUptime: ?float,
     *               averageResponse: ?int, responding: int}
     */
    private static function totals(array $rows): array
    {
        $byStatus = ['up' => 0, 'down' => 0, 'pending' => 0, 'paused' => 0];
        $uptimes = [];
        $responses = [];

        foreach ($rows as $row) {
            $server = $row['server'];
            $byStatus[$server->displayStatus()]++;

            if ($row['uptime'] !== null)
                $uptimes[] = $row['uptime'];

            if (!$server->isPaused() && $server->lastResponseMs !== null && !$server->lastCheckFailed())
                $responses[] = $server->lastResponseMs;
        }

        return [
            'count' => count($rows),
            'byStatus' => $byStatus,
            'averageUptime' => $uptimes !== [] ? array_sum($uptimes) / count($uptimes) : null,
            'averageResponse' => $responses !== [] ? (int) round(array_sum($responses) / count($responses)) : null,
            'responding' => count($responses),
        ];
    }
}
