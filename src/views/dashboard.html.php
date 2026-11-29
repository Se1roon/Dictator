<?php
/**
 * Overview.
 * Variables: $servers (all, list<Server>), $rows (filtered: server, bars, uptime, sparkline), $totals,
 *            $range, $ranges, $filter ('all' | 'down'), $search, $ongoingIncidents, $incidentEmails,
 *            $recentActivity (list<Incident>), $alertSettings, $addForm, $addDialogOpen, $user.
 *
 * Parts marked data-live="..." are refreshed every 60 seconds by app.js without reloading the page.
 */
$rangeConfig = $ranges[$range];
$utc = new DateTimeZone('UTC');
$downCount = $totals['byStatus']['down'];
$coveredCount = count(array_filter($servers, static fn (Server $s): bool => $s->alertsEnabled));
$alertsOn = $coveredCount > 0 && ($alertSettings->notifyDown || $alertSettings->notifyRecovery);

/** Link to the overview with some filters changed, keeping the others */
$link = static function (array $changes) use ($range, $filter, $search): string {
    $query = array_merge(['range' => $range, 'filter' => $filter, 'q' => $search], $changes);
    $query = array_filter([
        'range' => $query['range'] !== '30d' ? $query['range'] : null,
        'filter' => $query['filter'] === 'down' ? 'down' : null,
        'q' => $query['q'] !== '' ? $query['q'] : null,
    ]);

    return '/' . ($query !== [] ? '?' . http_build_query($query) : '');
};
?>
<form id="dashboard-filters" action="/" method="get" data-autosubmit>
    <?php if ($filter === 'down'): ?>
        <input type="hidden" name="filter" value="down">
    <?php endif; ?>
</form>

<header class="page-header">
    <div>
        <h1 class="page-header__title">Infrastructure overview</h1>
        <p class="page-header__subtitle">Your systems at a glance. Nothing left to guesswork.</p>
    </div>
    <?php if ($servers !== []): ?>
        <div class="page-header__actions">
            <label class="visually-hidden" for="dashboard-range">Time range</label>
            <div class="form__select-wrap select-compact">
                <select class="form__input" id="dashboard-range" name="range" form="dashboard-filters">
                    <?php foreach ($ranges as $key => $option): ?>
                        <option value="<?= $key ?>" <?= $key === $range ? 'selected' : '' ?>><?= e($option['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="icon icon--chevron-down" aria-hidden="true"></span>
            </div>
            <a class="button" href="/servers/new" data-dialog-open="add-server">
                <span class="icon icon--plus" aria-hidden="true"></span>
                Add server
            </a>
        </div>
    <?php endif; ?>
</header>

<div data-live="banners">
    <?php foreach ($ongoingIncidents as $incident): ?>
        <?= View::render('incidents/_banner', [
            'incident' => $incident,
            'downEmail' => $incidentEmails[$incident->id]['down'] ?? null,
        ]) ?>
    <?php endforeach; ?>
</div>

<?php if ($servers === []): ?>
    <section class="card empty-state">
        <h2 class="empty-state__title">No servers yet</h2>
        <p class="empty-state__text">Add your first server to start monitoring its status, uptime and response time.</p>
        <a class="button" href="/servers/new" data-dialog-open="add-server">
            <span class="icon icon--plus" aria-hidden="true"></span>
            Add server
        </a>
    </section>
<?php else: ?>
    <div class="stats" data-live="stats">
        <section class="stat">
            <h2 class="stat__label">Monitored servers</h2>
            <p class="stat__value"><?= $totals['count'] ?></p>
            <p class="stat__hint">
                <?= e(implode(' · ', array_filter([
                    $totals['byStatus']['up'] . ' operational',
                    $downCount > 0 ? $downCount . ' down' : null,
                    $totals['byStatus']['pending'] > 0 ? $totals['byStatus']['pending'] . ' pending' : null,
                    $totals['byStatus']['paused'] > 0 ? $totals['byStatus']['paused'] . ' paused' : null,
                ]))) ?>
            </p>
        </section>

        <section class="stat">
            <h2 class="stat__label">Average uptime</h2>
            <p class="stat__value <?= $totals['averageUptime'] !== null ? ($totals['averageUptime'] >= 99.9 ? 'text-up' : 'text-down') : '' ?>">
                <?= formatPercent($totals['averageUptime']) ?>
            </p>
            <p class="stat__hint">Across all servers · <?= e(strtolower($rangeConfig['label'])) ?></p>
        </section>

        <section class="stat">
            <h2 class="stat__label">Average response</h2>
            <p class="stat__value"><?= $totals['averageResponse'] !== null ? $totals['averageResponse'] . ' ms' : '—' ?></p>
            <p class="stat__hint">
                Latest check · <?= $totals['responding'] ?> responding <?= $totals['responding'] === 1 ? 'server' : 'servers' ?>
            </p>
        </section>

        <section class="stat">
            <h2 class="stat__label">Open incidents</h2>
            <p class="stat__value <?= $ongoingIncidents !== [] ? 'text-down' : '' ?>"><?= count($ongoingIncidents) ?></p>
            <p class="stat__hint">
                <?php if ($ongoingIncidents === []): ?>
                    All clear
                <?php else: ?>
                    <?= count($ongoingIncidents) > 1 ? 'Longest: ' : '' ?><?= e($ongoingIncidents[0]->serverName) ?>
                    · ongoing for <?= e(formatDuration($ongoingIncidents[0]->durationSeconds())) ?>
                <?php endif; ?>
            </p>
        </section>
    </div>

    <section class="card" aria-labelledby="servers-title">
        <header class="card__header card__header--toolbar">
            <h2 class="card__title" id="servers-title">Servers</h2>
            <span class="card__count"><?= sprintf('%02d', count($servers)) ?></span>

            <nav class="chips" aria-label="Show">
                <a class="chip" href="<?= e($link(['filter' => 'all'])) ?>" <?= $filter === 'all' ? 'aria-current="true"' : '' ?>>All servers</a>
                <a class="chip <?= $downCount > 0 ? 'chip--danger' : '' ?>" href="<?= e($link(['filter' => 'down'])) ?>"
                   <?= $filter === 'down' ? 'aria-current="true"' : '' ?>>Down (<?= $downCount ?>)</a>
            </nav>

            <div class="toolbar">
                <label class="visually-hidden" for="server-search">Search by name or endpoint</label>
                <input class="form__input toolbar__search" type="search" id="server-search" name="q" form="dashboard-filters"
                       value="<?= e($search) ?>" placeholder="Search by name or endpoint…" maxlength="100">
                <button class="button button--secondary" type="submit" form="dashboard-filters" data-autosubmit-button>Search</button>
            </div>
        </header>

        <table class="server-table">
            <thead>
                <tr>
                    <th scope="col">Server</th>
                    <th scope="col">Status</th>
                    <th scope="col">Uptime / <?= e($rangeConfig['short']) ?></th>
                    <th scope="col">Response</th>
                    <th scope="col">Alerts</th>
                    <th scope="col"><span class="visually-hidden">Details</span></th>
                </tr>
            </thead>
            <tbody data-live="server-rows">
                <?php if ($rows === []): ?>
                    <tr class="server-table__empty">
                        <td colspan="6">
                            <?= $search !== '' ? 'No servers match “' . e($search) . '”.' : 'No servers are down right now.' ?>
                            <a href="<?= e($link(['filter' => 'all', 'q' => ''])) ?>">Show all servers</a>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($rows as $row): ?>
                    <?php $server = $row['server']; ?>
                    <tr>
                        <td class="server-table__server">
                            <span class="server-table__name">
                                <a class="server-link" href="/servers/<?= $server->id ?>"><?= e($server->name) ?></a>
                                <span class="tag"><?= e($server->protocolLabel()) ?></span>
                            </span>
                            <span class="server-table__endpoint"><?= e($server->shortEndpoint()) ?></span>
                        </td>
                        <td class="server-table__status"><?= View::render('servers/_status', ['server' => $server]) ?></td>
                        <td class="server-table__uptime" data-label="Uptime / <?= e($rangeConfig['short']) ?>">
                            <?php $downBars = count(array_filter($row['bars'], static fn (array $b): bool => $b['up'] < $b['total'])); ?>
                            <span class="mini-bars" role="img"
                                  aria-label="<?= e(formatPercent($row['uptime'])) ?> uptime, <?= $downBars ?> <?= $downBars === 1 ? 'period' : 'periods' ?> with downtime">
                                <?php foreach ($row['bars'] as $bar): ?>
                                    <span class="mini-bars__bar mini-bars__bar--<?= $bar['total'] === 0 ? 'none' : ($bar['up'] === $bar['total'] ? 'up' : 'down') ?>"></span>
                                <?php endforeach; ?>
                            </span>
                            <span class="mini-bars__caption">
                                <span class="mini-bars__value"><?= formatPercent($row['uptime']) ?></span>
                                <span><?= e($rangeConfig['short']) ?></span>
                            </span>
                        </td>
                        <td class="server-table__response" data-label="Response">
                            <?php if ($server->lastCheckedAt === null): ?>
                                <span class="server-table__no-data">—</span>
                            <?php elseif ($server->lastCheckFailed()): ?>
                                <span class="response response--failed"><?= e($server->lastError) ?></span>
                            <?php else: ?>
                                <span class="response"><?= $server->lastResponseMs ?> ms</span>
                            <?php endif; ?>
                            <?php if ($row['sparkline'] !== ''): ?>
                                <svg class="sparkline<?= $server->displayStatus() === 'down' ? ' sparkline--down' : '' ?>"
                                     viewBox="0 0 <?= Sparkline::WIDTH ?> <?= Sparkline::HEIGHT ?>" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="<?= e($row['sparkline']) ?>" vector-effect="non-scaling-stroke"></path>
                                </svg>
                            <?php endif; ?>
                        </td>
                        <td class="server-table__alerts" data-label="Alerts">
                            <span class="alerts-state<?= $server->alertsEnabled ? ' alerts-state--on' : '' ?>">
                                <span class="icon icon--mail" aria-hidden="true"></span><?= $server->alertsEnabled ? 'On' : 'Off' ?>
                            </span>
                        </td>
                        <td class="server-table__go">
                            <a class="row-link" href="/servers/<?= $server->id ?>" aria-label="View <?= e($server->name) ?>">
                                <span class="icon icon--chevron-right" aria-hidden="true"></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <footer class="card__footer card__footer--split" data-live="server-footer">
            <span>
                <?= count($rows) === count($servers)
                    ? 'Showing all ' . count($servers) . ' ' . (count($servers) === 1 ? 'server' : 'servers')
                    : 'Showing ' . count($rows) . ' of ' . count($servers) . ' servers' ?>
            </span>
            <span class="auto-refresh">Auto-refresh every 60s · Updated <?= e((new DateTimeImmutable('now', $utc))->format('H:i')) ?> UTC</span>
        </footer>
    </section>

    <div class="dashboard-bottom" data-live="bottom">
        <section class="card activity" aria-labelledby="activity-title">
            <header class="card__header">
                <h2 class="card__title" id="activity-title">Recent activity</h2>
                <a class="card__link card__link--end" href="/incidents">
                    All incidents <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            </header>

            <?php if ($recentActivity === []): ?>
                <p class="table-empty">No incidents yet. Outages and recoveries will show up here.</p>
            <?php else: ?>
                <ul class="activity__list">
                    <?php foreach ($recentActivity as $incident): ?>
                        <?php
                        [$icon, $tone, $title, $detail, $at] = match (true) {
                            $incident->isOngoing() => [
                                'alert-circle', 'text-down', $incident->serverName . ' went down',
                                $incident->cause . ' · ongoing for ' . formatDuration($incident->durationSeconds()),
                                $incident->startedAt,
                            ],
                            $incident->closeReason === 'recovered' => [
                                'check-circle', 'text-up', $incident->serverName . ' recovered',
                                $incident->cause . ' · Resolved after ' . formatDuration($incident->durationSeconds()),
                                $incident->resolvedAt,
                            ],
                            default => [
                                'check-circle', 'muted', $incident->serverName . ': incident closed',
                                $incident->closeLabel() . ' · after ' . formatDuration($incident->durationSeconds()),
                                $incident->resolvedAt,
                            ],
                        };
                        ?>
                        <li class="activity__item">
                            <span class="icon icon--<?= $icon ?> <?= $tone ?>" aria-hidden="true"></span>
                            <div class="activity__text">
                                <a class="activity__title" href="/incidents#incident-<?= $incident->id ?>"><?= e($title) ?></a>
                                <span class="activity__detail"><?= e($detail) ?></span>
                            </div>
                            <time class="activity__time" datetime="<?= e($at->format(DATE_ATOM)) ?>">
                                <?= e($at->setTimezone($utc)->format('M j, H:i')) ?>
                            </time>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="card alerts-card" aria-labelledby="alerts-card-title">
            <header class="card__header">
                <span class="icon icon--mail <?= $alertsOn ? 'text-up' : 'muted' ?>" aria-hidden="true"></span>
                <h2 class="card__title" id="alerts-card-title">Email alerts are <?= $alertsOn ? 'on' : 'off' ?></h2>
                <a class="card__link card__link--end" href="/alert-settings">
                    Manage <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            </header>
            <p class="alerts-card__recipient"><?= e($alertSettings->recipientEmail) ?></p>
            <p class="alerts-card__text">
                <?= $coveredCount ?> of <?= count($servers) ?> <?= count($servers) === 1 ? 'server' : 'servers' ?> covered
                · <?= e($alertSettings->kindsLabel() === 'Off' ? 'No alert emails' : $alertSettings->kindsLabel() . ' alerts') ?>
            </p>
        </section>
    </div>
<?php endif; ?>

<?= View::render('servers/_dialog', [
    'dialogId' => 'add-server',
    'title' => 'Add server',
    'subtitle' => 'Start monitoring an endpoint in a few simple steps.',
    'action' => '/servers',
    'submitLabel' => 'Add server',
    'form' => $addForm,
    'open' => $addDialogOpen,
    'closeUrl' => '/',
    'alertSettings' => $alertSettings,
]) ?>
