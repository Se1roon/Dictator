<?php
/**
 * Server page, Overview tab.
 * Variables: $server, $alertSettings, $uptime (?float, 30 days), $summary (StatsRepository::incidentSummary),
 *            $range (key of ResponseChart::RANGES), $responseStats, $chart (ResponseChart::build),
 *            $bars (StatsRepository::uptimeBars), $latestIncident (?Incident), $latestIncidentEmails (kind => Notification).
 */
$uptimeTarget = 99.9; ## ? Shown as "Above/Below the 99.9% uptime target"

$base = '/servers/' . $server->id;
$utcZone = new DateTimeZone('UTC');
$ms = static fn (?int $value): string => $value !== null ? $value . ' ms' : '—';
$downEmail = $latestIncidentEmails['down'] ?? null;
$recoveryEmail = $latestIncidentEmails['recovery'] ?? null;
$time = static fn (DateTimeImmutable $t): string => $t->setTimezone($utcZone)->format('H:i:s');
$dayTime = static fn (DateTimeImmutable $t): string => formatDate($t->setTimezone($utcZone), 'month_day_time');
$target = Translator::current()->number($uptimeTarget, 1);
?>
<div class="stats">
    <section class="stat">
        <h2 class="stat__label"><?= e(t('servers.overview.uptime_30_days')) ?></h2>
        <p class="stat__value <?= $uptime !== null ? ($uptime >= $uptimeTarget ? 'text-up' : 'text-down') : '' ?>"><?= formatPercent($uptime) ?></p>
        <p class="stat__hint">
            <?= e(match (true) {
                $uptime === null => t('servers.overview.no_checks_yet'),
                $uptime >= $uptimeTarget => t('servers.overview.above_target', ['target' => $target]),
                default => t('servers.overview.below_target', ['target' => $target]),
            }) ?>
        </p>
    </section>

    <section class="stat">
        <h2 class="stat__label"><?= e(t('servers.overview.current_response')) ?></h2>
        <?php if ($server->lastCheckFailed()): ?>
            <p class="stat__value stat__value--text text-down"><?= e(checkError($server->lastError)) ?></p>
        <?php else: ?>
            <p class="stat__value"><?= $ms($server->lastResponseMs) ?></p>
        <?php endif; ?>
        <p class="stat__hint"><?= e(t('servers.overview.latest_check')) ?></p>
    </section>

    <section class="stat">
        <h2 class="stat__label"><?= e(t('servers.overview.downtime_30_days')) ?></h2>
        <p class="stat__value"><?= e(formatDuration($summary['downtimeSeconds'])) ?></p>
        <p class="stat__hint">
            <?= e($summary['lastStartedAt'] !== null
                ? t('servers.overview.last_outage', ['date' => formatDate($summary['lastStartedAt']->setTimezone($utcZone), 'month_day')])
                : t('servers.overview.no_outages')) ?>
        </p>
    </section>

    <section class="stat">
        <h2 class="stat__label"><?= e(t('servers.overview.incidents_30_days')) ?></h2>
        <p class="stat__value"><?= $summary['incidentCount'] ?></p>
        <p class="stat__hint <?= $summary['ongoingCount'] > 0 ? 'text-down' : '' ?>">
            <?= e(match (true) {
                $summary['ongoingCount'] > 0 => t('servers.overview.ongoing_now'),
                $summary['incidentCount'] > 0 => t('servers.overview.resolved_none_active'),
                default => t('servers.overview.no_active_incidents'),
            }) ?>
        </p>
    </section>
</div>

<section class="card chart-card" id="response-time" aria-labelledby="response-time-title">
    <header class="chart-card__header">
        <div>
            <h2 class="card__title" id="response-time-title"><?= e(t('servers.overview.response_time')) ?></h2>
            <p class="chart-card__note"><?= e(t('chart.note.' . $range)) ?></p>
        </div>
        <nav class="segmented" aria-label="<?= e(t('servers.overview.time_range')) ?>">
            <?php foreach (array_keys(ResponseChart::RANGES) as $key): ?>
                <a class="segmented__option" href="<?= $base ?>?range=<?= $key ?>#response-time"
                   <?= $key === $range ? 'aria-current="true"' : '' ?>><?= e(t('chart.range.' . $key)) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

    <dl class="chart-stats">
        <div><dt><?= e(t('servers.overview.average')) ?></dt><dd><?= $ms($responseStats['average']) ?></dd></div>
        <div><dt>P95</dt><dd><?= $ms($responseStats['p95']) ?></dd></div>
        <div><dt><?= e(t('servers.overview.minimum')) ?></dt><dd><?= $ms($responseStats['min']) ?></dd></div>
        <div><dt><?= e(t('servers.overview.maximum')) ?></dt><dd><?= $ms($responseStats['max']) ?></dd></div>
    </dl>

    <?= View::render('servers/_chart', ['chart' => $chart]) ?>

    <footer class="chart-card__footer">
        <span class="legend-line"><?= e(t('servers.overview.response_time_ms')) ?></span>
        <?php if ($chart['from'] !== null): ?>
            <span class="chart-card__range">
                <?= e(mb_strtoupper($dayTime($chart['from']))) ?> – <?= e(mb_strtoupper($dayTime($chart['to']))) ?> UTC
            </span>
        <?php endif; ?>
    </footer>
</section>

<section class="card uptime-card" aria-labelledby="uptime-title">
    <header class="uptime-card__header">
        <h2 class="card__title" id="uptime-title"><?= e(t('servers.overview.uptime_history')) ?> <span class="uptime-card__period">/ <?= e(t('ranges.last_30_days.label')) ?></span></h2>
        <span class="uptime-card__value <?= $uptime !== null && $uptime < $uptimeTarget ? 'text-down' : 'text-up' ?>"><?= formatPercent($uptime) ?></span>
    </header>

    <?php $downBars = count(array_filter($bars, static fn (array $bar): bool => $bar['up'] < $bar['total'])); ?>
    <div class="uptime-bars" role="img" aria-label="<?= e(tn('servers.overview.uptime_bars_label', $downBars)) ?>">
        <?php foreach ($bars as $bar): ?>
            <?php
            $state = match (true) {
                $bar['total'] === 0 => 'none',
                $bar['up'] === $bar['total'] => 'up',
                default => 'down',
            };
            $period = $dayTime($bar['start']) . ' – ' . $dayTime($bar['end']) . ' UTC';
            $detail = $bar['total'] === 0
                ? t('servers.overview.bar_no_checks')
                : t('servers.overview.bar_detail', [
                    'percent' => formatPercent(100 * $bar['up'] / $bar['total']),
                    'up' => $bar['up'],
                    'total' => $bar['total'],
                ]);
            ?>
            <span class="uptime-bar uptime-bar--<?= $state ?>" title="<?= e($period . ' · ' . $detail) ?>"></span>
        <?php endforeach; ?>
    </div>

    <div class="uptime-axis">
        <span><?= e(mb_strtoupper(formatDate($bars[0]['start']->setTimezone($utcZone), 'month_day'))) ?></span>
        <span class="uptime-legend">
            <span class="uptime-legend__item uptime-legend__item--up"><?= e(t('servers.status.operational')) ?></span>
            <span class="uptime-legend__item uptime-legend__item--down"><?= e(t('servers.overview.downtime')) ?></span>
            <span><?= e(t('servers.overview.bar_hours')) ?></span>
        </span>
        <span><?= e(mb_strtoupper(t('servers.overview.today'))) ?></span>
    </div>
</section>

<div class="server-columns">
    <section class="card recent-incident" aria-labelledby="recent-incident-title">
        <header class="card__header">
            <h2 class="card__title" id="recent-incident-title"><?= e(t('servers.overview.recent_incidents')) ?></h2>
            <span class="card__note"><?= e(t('ranges.last_30_days.label')) ?></span>
        </header>

        <?php if ($latestIncident === null): ?>
            <p class="table-empty"><?= e(t('servers.overview.no_incidents_30_days')) ?></p>
        <?php else: ?>
            <div class="recent-incident__body">
                <div class="recent-incident__title-row">
                    <span class="icon icon--<?= $latestIncident->isOngoing() ? 'alert-circle text-down' : 'check-circle text-up' ?>" aria-hidden="true"></span>
                    <h3 class="recent-incident__title"><?= e($latestIncident->title()) ?></h3>
                    <?php if ($latestIncident->isOngoing()): ?>
                        <span class="badge badge--down"><?= e(t('incidents.ongoing')) ?></span>
                    <?php else: ?>
                        <span class="badge badge--<?= $latestIncident->closeReason === 'recovered' ? 'up' : 'pending' ?>"><?= e($latestIncident->closeLabel()) ?></span>
                    <?php endif; ?>
                </div>
                <p class="recent-incident__when">
                    <?= e(mb_strtoupper(formatDate($latestIncident->startedAt->setTimezone($utcZone)))) ?>
                    · <?= $time($latestIncident->startedAt) ?> – <?= $latestIncident->resolvedAt !== null ? $time($latestIncident->resolvedAt) : e(t('servers.overview.now')) ?> UTC
                </p>
                <p class="recent-incident__duration">
                    <?= e(t($latestIncident->isOngoing() ? 'servers.overview.downtime_so_far' : 'servers.overview.downtime_total', ['duration' => formatDuration($latestIncident->durationSeconds())])) ?>
                </p>

                <ol class="timeline">
                    <li><time><?= $time($latestIncident->startedAt) ?></time> <?= e(t('servers.overview.stopped_responding', ['problem' => $latestIncident->title()])) ?></li>
                    <?php if ($downEmail?->status === 'sent' && $downEmail->sentAt !== null): ?>
                        <li><time><?= $time($downEmail->sentAt) ?></time> <?= e(t('servers.overview.alert_emailed', ['email' => $downEmail->recipient])) ?></li>
                    <?php endif; ?>
                    <?php if ($latestIncident->resolvedAt !== null): ?>
                        <li>
                            <time><?= $time($latestIncident->resolvedAt) ?></time>
                            <?= e(match ($latestIncident->closeReason) {
                                'paused' => t('incidents.closed.paused'),
                                'endpoint_changed' => t('incidents.closed.endpoint_changed'),
                                default => t('servers.overview.recovered'),
                            }) ?><?= $recoveryEmail?->status === 'sent' ? ' · ' . e(t('servers.overview.recovery_delivered')) : '' ?>
                        </li>
                    <?php endif; ?>
                </ol>
            </div>
        <?php endif; ?>

        <footer class="card__footer card__footer--split">
            <span class="<?= $summary['ongoingCount'] > 0 ? 'text-down' : 'text-up' ?>">
                <?= e(t($summary['ongoingCount'] > 0 ? 'servers.overview.incident_ongoing' : 'servers.overview.no_active_incidents')) ?>
            </span>
            <?php if ($latestIncident !== null): ?>
                <a class="card__link" href="<?= $base ?>/incidents#incident-<?= $latestIncident->id ?>">
                    <?= e(t('servers.overview.view_details')) ?> <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            <?php endif; ?>
        </footer>
    </section>

    <section class="card monitoring-settings" aria-labelledby="monitoring-settings-title">
        <header class="card__header">
            <h2 class="card__title" id="monitoring-settings-title"><?= e(t('servers.overview.monitoring_settings')) ?></h2>
            <a class="card__link card__link--end" href="<?= $base ?>/edit" data-dialog-open="edit-server">
                <?= e(t('servers.overview.edit')) ?> <span class="icon icon--arrow-right" aria-hidden="true"></span>
            </a>
        </header>

        <dl class="key-values">
            <div><dt><?= e(t('servers.overview.check_interval')) ?></dt><dd><?= e($server->intervalLabel()) ?></dd></div>
            <div><dt><?= e(t('servers.overview.timeout')) ?></dt><dd><?= e(tn('servers.overview.seconds', $server->timeoutSeconds)) ?></dd></div>
            <div><dt><?= e(t('servers.overview.expected_response')) ?></dt><dd><?= e($server->isHttp() ? 'HTTP 2xx' : t('servers.overview.tcp_connection')) ?></dd></div>
        </dl>

        <div class="monitoring-settings__email">
            <div class="toggle-row">
                <span class="toggle-row__label" id="server-alerts-label">
                    <span class="icon icon--mail" aria-hidden="true"></span>
                    <?= e(t('servers.overview.email_alerts')) ?>
                </span>
                <?php ## ? With JavaScript the switch posts with fetch() and flips in place (alerts-switch.js) ?>
                <form action="<?= $base ?>/alerts" method="post" data-fetch data-alerts-switch>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="enabled" value="<?= $server->alertsEnabled ? '0' : '1' ?>">
                    <button class="switch switch--button" type="submit" role="switch"
                            aria-checked="<?= $server->alertsEnabled ? 'true' : 'false' ?>" aria-labelledby="server-alerts-label"
                            title="<?= e(t($server->alertsEnabled ? 'servers.overview.turn_alerts_off' : 'servers.overview.turn_alerts_on')) ?>"
                            data-title-on="<?= e(t('servers.overview.turn_alerts_off')) ?>"
                            data-title-off="<?= e(t('servers.overview.turn_alerts_on')) ?>"></button>
                </form>
            </div>

            <?php ## ? Both versions are on the page, so the switch can show the right one without a reload ?>
            <div data-alerts-details="on" <?= $server->alertsEnabled ? '' : 'hidden' ?>>
                <p class="monitoring-settings__recipient"><?= e($alertSettings->recipientEmail) ?></p>
                <p class="toggle-row__text">
                    <?= e($alertSettings->notifyDown
                        ? tn('alerts.notify_after', $alertSettings->failureThreshold)
                        : t('servers.overview.down_alerts_off')) ?>
                    <?= e(t($alertSettings->notifyRecovery ? 'servers.overview.recovery_on' : 'servers.overview.recovery_off')) ?>
                </p>
                <button class="link-button" type="submit" form="server-test-email" data-busy-label="<?= e(t('alerts.sending')) ?>">
                    <span class="icon icon--send" aria-hidden="true"></span>
                    <?= e(t('alerts.send_test')) ?>
                </button>
            </div>
            <p class="toggle-row__text" data-alerts-details="off" <?= $server->alertsEnabled ? 'hidden' : '' ?>><?= e(t('servers.overview.no_emails')) ?></p>
        </div>
    </section>
</div>

<form id="server-test-email" action="/alert-settings/test" method="post" hidden data-fetch>
    <?= Csrf::field() ?>
    <input type="hidden" name="return_to" value="<?= $base ?>">
</form>
