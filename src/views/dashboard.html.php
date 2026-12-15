<?php
/**
 * Overview.
 * Variables: $servers (all, list<Server>), $rows (filtered: server, bars, uptime, sparkline), $totals,
 *            $range, $ranges, $filter ('all' | 'down'), $search, $ongoingIncidents, $incidentEmails,
 *            $recentActivity (list<Incident>), $alertSettings, $addForm, $addDialogOpen, $user.
 *
 * Parts marked data-live="..." are refreshed every 60 seconds by app.js without reloading the page.
 */
$rangeName = $ranges[$range]['name'];
$rangeShort = t('ranges.' . $rangeName . '.short');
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
        <h1 class="page-header__title"><?= e(t('dashboard.title')) ?></h1>
        <p class="page-header__subtitle"><?= e(t('dashboard.subtitle')) ?></p>
    </div>
    <?php if ($servers !== []): ?>
        <div class="page-header__actions">
            <label class="visually-hidden" for="dashboard-range"><?= e(t('servers.overview.time_range')) ?></label>
            <div class="form__select-wrap select-compact">
                <select class="form__input" id="dashboard-range" name="range" form="dashboard-filters">
                    <?php foreach ($ranges as $key => $option): ?>
                        <option value="<?= $key ?>" <?= $key === $range ? 'selected' : '' ?>><?= e(t('ranges.' . $option['name'] . '.label')) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="icon icon--chevron-down" aria-hidden="true"></span>
            </div>
            <a class="button" href="/servers/new" data-dialog-open="add-server">
                <span class="icon icon--plus" aria-hidden="true"></span>
                <?= e(t('servers.dialog.add_title')) ?>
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
        <h2 class="empty-state__title"><?= e(t('alerts.page.no_servers')) ?></h2>
        <p class="empty-state__text"><?= e(t('dashboard.empty_text')) ?></p>
        <a class="button" href="/servers/new" data-dialog-open="add-server">
            <span class="icon icon--plus" aria-hidden="true"></span>
            <?= e(t('servers.dialog.add_title')) ?>
        </a>
    </section>
<?php else: ?>
    <div class="stats" data-live="stats">
        <section class="stat">
            <h2 class="stat__label"><?= e(t('admin.users.stat_servers')) ?></h2>
            <p class="stat__value"><?= $totals['count'] ?></p>
            <p class="stat__hint">
                <?= e(implode(' · ', array_filter([
                    tn('dashboard.count_operational', $totals['byStatus']['up']),
                    $downCount > 0 ? tn('servers.count_down', $downCount) : null,
                    $totals['byStatus']['pending'] > 0 ? tn('dashboard.count_pending', $totals['byStatus']['pending']) : null,
                    $totals['byStatus']['paused'] > 0 ? tn('servers.count_paused', $totals['byStatus']['paused']) : null,
                ]))) ?>
            </p>
        </section>

        <section class="stat">
            <h2 class="stat__label"><?= e(t('dashboard.average_uptime')) ?></h2>
            <p class="stat__value <?= $totals['averageUptime'] !== null ? ($totals['averageUptime'] >= 99.9 ? 'text-up' : 'text-down') : '' ?>">
                <?= formatPercent($totals['averageUptime']) ?>
            </p>
            <p class="stat__hint"><?= e(t('dashboard.across_all_servers', ['range' => mb_strtolower(t('ranges.' . $rangeName . '.label'))])) ?></p>
        </section>

        <section class="stat">
            <h2 class="stat__label"><?= e(t('dashboard.average_response')) ?></h2>
            <p class="stat__value"><?= $totals['averageResponse'] !== null ? $totals['averageResponse'] . ' ms' : '—' ?></p>
            <p class="stat__hint"><?= e(tn('dashboard.responding', $totals['responding'])) ?></p>
        </section>

        <section class="stat">
            <h2 class="stat__label"><?= e(t('dashboard.open_incidents')) ?></h2>
            <p class="stat__value <?= $ongoingIncidents !== [] ? 'text-down' : '' ?>"><?= count($ongoingIncidents) ?></p>
            <p class="stat__hint">
                <?= e(match (true) {
                    $ongoingIncidents === [] => t('admin.users.all_clear'),
                    count($ongoingIncidents) > 1 => t('dashboard.longest_ongoing', ['name' => $ongoingIncidents[0]->serverName, 'duration' => formatDuration($ongoingIncidents[0]->durationSeconds())]),
                    default => t('dashboard.ongoing_for', ['name' => $ongoingIncidents[0]->serverName, 'duration' => formatDuration($ongoingIncidents[0]->durationSeconds())]),
                }) ?>
            </p>
        </section>
    </div>

    <section class="card" aria-labelledby="servers-title">
        <header class="card__header card__header--toolbar">
            <h2 class="card__title" id="servers-title"><?= e(t('nav.servers')) ?></h2>
            <span class="card__count"><?= sprintf('%02d', count($servers)) ?></span>

            <nav class="chips" aria-label="<?= e(t('dashboard.show')) ?>">
                <a class="chip" href="<?= e($link(['filter' => 'all'])) ?>" <?= $filter === 'all' ? 'aria-current="true"' : '' ?>><?= e(t('servers.page.all_servers')) ?></a>
                <a class="chip <?= $downCount > 0 ? 'chip--danger' : '' ?>" href="<?= e($link(['filter' => 'down'])) ?>"
                   <?= $filter === 'down' ? 'aria-current="true"' : '' ?>><?= e(t('dashboard.down_filter', ['count' => $downCount])) ?></a>
            </nav>

            <div class="toolbar">
                <label class="visually-hidden" for="server-search"><?= e(t('dashboard.search')) ?></label>
                <input class="form__input toolbar__search" type="search" id="server-search" name="q" form="dashboard-filters"
                       value="<?= e($search) ?>" placeholder="<?= e(t('dashboard.search')) ?>…" maxlength="100">
                <button class="button button--secondary" type="submit" form="dashboard-filters" data-autosubmit-button><?= e(t('dashboard.search_button')) ?></button>
            </div>
        </header>

        <table class="server-table">
            <thead>
                <tr>
                    <th scope="col"><?= e(t('incidents.server')) ?></th>
                    <th scope="col"><?= e(t('incidents.status')) ?></th>
                    <th scope="col"><?= e(t('dashboard.col_uptime', ['range' => $rangeShort])) ?></th>
                    <th scope="col"><?= e(t('dashboard.col_response')) ?></th>
                    <th scope="col" class="hide-on-tablet"><?= e(t('dashboard.col_alerts')) ?></th>
                    <th scope="col"><span class="visually-hidden"><?= e(t('dashboard.col_details')) ?></span></th>
                </tr>
            </thead>
            <tbody data-live="server-rows">
                <?php if ($rows === []): ?>
                    <tr class="server-table__empty">
                        <td colspan="6">
                            <?= e($search !== '' ? t('dashboard.no_match', ['search' => $search]) : t('dashboard.none_down')) ?>
                            <a href="<?= e($link(['filter' => 'all', 'q' => ''])) ?>"><?= e(t('dashboard.show_all')) ?></a>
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
                        <td class="server-table__uptime" data-label="<?= e(t('dashboard.col_uptime', ['range' => $rangeShort])) ?>">
                            <?php $downBars = count(array_filter($row['bars'], static fn (array $b): bool => $b['up'] < $b['total'])); ?>
                            <span class="mini-bars" role="img"
                                  aria-label="<?= e(tn('dashboard.uptime_bars_label', $downBars, ['uptime' => formatPercent($row['uptime'])])) ?>">
                                <?php foreach ($row['bars'] as $bar): ?>
                                    <span class="mini-bars__bar mini-bars__bar--<?= $bar['total'] === 0 ? 'none' : ($bar['up'] === $bar['total'] ? 'up' : 'down') ?>"></span>
                                <?php endforeach; ?>
                            </span>
                            <span class="mini-bars__caption">
                                <span class="mini-bars__value"><?= formatPercent($row['uptime']) ?></span>
                                <span><?= e($rangeShort) ?></span>
                            </span>
                        </td>
                        <td class="server-table__response" data-label="<?= e(t('dashboard.col_response')) ?>">
                            <?php if ($server->lastCheckedAt === null): ?>
                                <span class="server-table__no-data">—</span>
                            <?php elseif ($server->lastCheckFailed()): ?>
                                <span class="response response--failed"><?= e(checkError($server->lastError)) ?></span>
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
                        <td class="server-table__alerts hide-on-tablet" data-label="<?= e(t('dashboard.col_alerts')) ?>">
                            <span class="alerts-state<?= $server->alertsEnabled ? ' alerts-state--on' : '' ?>">
                                <span class="icon icon--mail" aria-hidden="true"></span><?= e(t($server->alertsEnabled ? 'dashboard.alerts_on' : 'dashboard.alerts_off')) ?>
                            </span>
                        </td>
                        <td class="server-table__go">
                            <a class="row-link" href="/servers/<?= $server->id ?>" aria-label="<?= e(t('dashboard.view_server', ['name' => $server->name])) ?>">
                                <span class="icon icon--chevron-right" aria-hidden="true"></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <footer class="card__footer card__footer--split" data-live="server-footer">
            <span>
                <?= e(count($rows) === count($servers)
                    ? tn('dashboard.showing_all', count($servers))
                    : tn('dashboard.showing_some', count($servers), ['shown' => count($rows)])) ?>
            </span>
            <span class="auto-refresh"><?= e(t('dashboard.auto_refresh', ['time' => (new DateTimeImmutable('now', $utc))->format('H:i')])) ?></span>
        </footer>
    </section>

    <div class="dashboard-bottom" data-live="bottom">
        <section class="card activity" aria-labelledby="activity-title">
            <header class="card__header">
                <h2 class="card__title" id="activity-title"><?= e(t('dashboard.recent_activity')) ?></h2>
                <a class="card__link card__link--end" href="/incidents">
                    <?= e(t('dashboard.all_incidents')) ?> <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            </header>

            <?php if ($recentActivity === []): ?>
                <p class="table-empty"><?= e(t('dashboard.no_activity')) ?></p>
            <?php else: ?>
                <ul class="activity__list">
                    <?php foreach ($recentActivity as $incident): ?>
                        <?php
                        $duration = formatDuration($incident->durationSeconds());
                        [$icon, $tone, $title, $detail, $at] = match (true) {
                            $incident->isOngoing() => [
                                'alert-circle', 'text-down', t('dashboard.activity.went_down', ['name' => $incident->serverName]),
                                t('dashboard.activity.ongoing', ['cause' => checkError($incident->cause), 'duration' => $duration]),
                                $incident->startedAt,
                            ],
                            $incident->closeReason === 'recovered' => [
                                'check-circle', 'text-up', t('dashboard.activity.recovered', ['name' => $incident->serverName]),
                                t('dashboard.activity.resolved_after', ['cause' => checkError($incident->cause), 'duration' => $duration]),
                                $incident->resolvedAt,
                            ],
                            default => [
                                'check-circle', 'muted', t('dashboard.activity.closed', ['name' => $incident->serverName]),
                                t('dashboard.activity.closed_after', ['reason' => $incident->closeLabel(), 'duration' => $duration]),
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
                                <?= e(formatDate($at->setTimezone($utc), 'month_day_time')) ?>
                            </time>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="card alerts-card" aria-labelledby="alerts-card-title">
            <header class="card__header">
                <span class="icon icon--mail <?= $alertsOn ? 'text-up' : 'muted' ?>" aria-hidden="true"></span>
                <h2 class="card__title" id="alerts-card-title"><?= e(t($alertsOn ? 'dashboard.alerts_card_on' : 'dashboard.alerts_card_off')) ?></h2>
                <a class="card__link card__link--end" href="/alert-settings">
                    <?= e(t('dashboard.manage')) ?> <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            </header>
            <p class="alerts-card__recipient"><?= e($alertSettings->recipientEmail) ?></p>
            <p class="alerts-card__text">
                <?= e(tn('alerts.covered', count($servers), ['covered' => $coveredCount])) ?>
                · <?= e(t('dashboard.kinds.' . $alertSettings->kinds())) ?>
            </p>
        </section>
    </div>
<?php endif; ?>

<?= View::render('servers/_dialog', [
    'dialogId' => 'add-server',
    'title' => t('servers.dialog.add_title'),
    'subtitle' => t('servers.dialog.add_subtitle'),
    'action' => '/servers',
    'submitLabel' => t('servers.dialog.add_submit'),
    'form' => $addForm,
    'open' => $addDialogOpen,
    'closeUrl' => '/',
    'alertSettings' => $alertSettings,
]) ?>
