<?php
/**
 * Server page, Overview tab.
 * Variables: $server, $alertSettings, $uptime (?float, 30 days), $summary (StatsRepository::incidentSummary),
 *            $range (key of ResponseChart::RANGES), $responseStats, $chart (ResponseChart::build),
 *            $bars (StatsRepository::uptimeBars), $latestIncident (?Incident), $latestIncidentEmails (kind => Notification).
 */
$uptimeTarget = 99.9; ## ? Shown as "Above/Below the 99.9% uptime target"

$base = '/servers/' . $server->id;
$ms = static fn (?int $value): string => $value !== null ? $value . ' ms' : '—';
$downEmail = $latestIncidentEmails['down'] ?? null;
$recoveryEmail = $latestIncidentEmails['recovery'] ?? null;
$time = static fn (DateTimeImmutable $t): string => $t->setTimezone(new DateTimeZone('UTC'))->format('H:i:s');
?>
<div class="stats">
    <section class="stat">
        <h2 class="stat__label">Uptime · last 30 days</h2>
        <p class="stat__value <?= $uptime !== null ? ($uptime >= $uptimeTarget ? 'text-up' : 'text-down') : '' ?>"><?= formatPercent($uptime) ?></p>
        <p class="stat__hint">
            <?= $uptime === null ? 'No checks yet' : ($uptime >= $uptimeTarget ? 'Above' : 'Below') . ' the ' . $uptimeTarget . '% uptime target' ?>
        </p>
    </section>

    <section class="stat">
        <h2 class="stat__label">Current response time</h2>
        <?php if ($server->lastCheckFailed()): ?>
            <p class="stat__value stat__value--text text-down"><?= e($server->lastError) ?></p>
        <?php else: ?>
            <p class="stat__value"><?= $ms($server->lastResponseMs) ?></p>
        <?php endif; ?>
        <p class="stat__hint">Latest check</p>
    </section>

    <section class="stat">
        <h2 class="stat__label">Total downtime · 30 days</h2>
        <p class="stat__value"><?= $summary['downtimeSeconds'] > 0 ? e(formatDuration($summary['downtimeSeconds'])) : '0s' ?></p>
        <p class="stat__hint">
            <?= $summary['lastStartedAt'] !== null
                ? 'Last outage on ' . e($summary['lastStartedAt']->setTimezone(new DateTimeZone('UTC'))->format('F j'))
                : 'No outages' ?>
        </p>
    </section>

    <section class="stat">
        <h2 class="stat__label">Incidents · last 30 days</h2>
        <p class="stat__value"><?= $summary['incidentCount'] ?></p>
        <p class="stat__hint <?= $summary['ongoingCount'] > 0 ? 'text-down' : '' ?>">
            <?= match (true) {
                $summary['ongoingCount'] > 0 => 'Ongoing now',
                $summary['incidentCount'] > 0 => 'Resolved · no active incidents',
                default => 'No active incidents',
            } ?>
        </p>
    </section>
</div>

<section class="card chart-card" id="response-time" aria-labelledby="response-time-title">
    <header class="chart-card__header">
        <div>
            <h2 class="card__title" id="response-time-title">Response time</h2>
            <p class="chart-card__note"><?= e(ResponseChart::RANGES[$range]['note']) ?></p>
        </div>
        <nav class="segmented" aria-label="Time range">
            <?php foreach (ResponseChart::RANGES as $key => $option): ?>
                <a class="segmented__option" href="<?= $base ?>?range=<?= $key ?>#response-time"
                   <?= $key === $range ? 'aria-current="true"' : '' ?>><?= e($option['label']) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

    <dl class="chart-stats">
        <div><dt>Average</dt><dd><?= $ms($responseStats['average']) ?></dd></div>
        <div><dt>P95</dt><dd><?= $ms($responseStats['p95']) ?></dd></div>
        <div><dt>Minimum</dt><dd><?= $ms($responseStats['min']) ?></dd></div>
        <div><dt>Maximum</dt><dd><?= $ms($responseStats['max']) ?></dd></div>
    </dl>

    <?= View::render('servers/_chart', ['chart' => $chart]) ?>

    <footer class="chart-card__footer">
        <span class="legend-line">Response time (ms)</span>
        <?php if ($chart['from'] !== null): ?>
            <span class="chart-card__range">
                <?= e(strtoupper($chart['from']->setTimezone(new DateTimeZone('UTC'))->format('M j, H:i'))) ?>
                – <?= e(strtoupper($chart['to']->setTimezone(new DateTimeZone('UTC'))->format('M j, H:i'))) ?> UTC
            </span>
        <?php endif; ?>
    </footer>
</section>

<section class="card uptime-card" aria-labelledby="uptime-title">
    <header class="uptime-card__header">
        <h2 class="card__title" id="uptime-title">Uptime history <span class="uptime-card__period">/ Last 30 days</span></h2>
        <span class="uptime-card__value <?= $uptime !== null && $uptime < $uptimeTarget ? 'text-down' : 'text-up' ?>"><?= formatPercent($uptime) ?></span>
    </header>

    <?php $downBars = count(array_filter($bars, static fn (array $bar): bool => $bar['up'] < $bar['total'])); ?>
    <div class="uptime-bars" role="img"
         aria-label="Uptime in 12-hour periods over the last 30 days: <?= $downBars ?> <?= $downBars === 1 ? 'period' : 'periods' ?> with downtime">
        <?php foreach ($bars as $bar): ?>
            <?php
            $state = match (true) {
                $bar['total'] === 0 => 'none',
                $bar['up'] === $bar['total'] => 'up',
                default => 'down',
            };
            $period = $bar['start']->setTimezone(new DateTimeZone('UTC'))->format('M j, H:i') . ' – '
                . $bar['end']->setTimezone(new DateTimeZone('UTC'))->format('M j, H:i') . ' UTC';
            $detail = $bar['total'] === 0
                ? 'no checks'
                : formatPercent(100 * $bar['up'] / $bar['total']) . ' up (' . $bar['up'] . ' of ' . $bar['total'] . ' checks)';
            ?>
            <span class="uptime-bar uptime-bar--<?= $state ?>" title="<?= e($period . ' · ' . $detail) ?>"></span>
        <?php endforeach; ?>
    </div>

    <div class="uptime-axis">
        <span><?= e(strtoupper($bars[0]['start']->setTimezone(new DateTimeZone('UTC'))->format('M j'))) ?></span>
        <span class="uptime-legend">
            <span class="uptime-legend__item uptime-legend__item--up">Operational</span>
            <span class="uptime-legend__item uptime-legend__item--down">Downtime</span>
            <span>Each bar = 12 hours</span>
        </span>
        <span>TODAY</span>
    </div>
</section>

<div class="server-columns">
    <section class="card recent-incident" aria-labelledby="recent-incident-title">
        <header class="card__header">
            <h2 class="card__title" id="recent-incident-title">Recent incidents</h2>
            <span class="card__note">Last 30 days</span>
        </header>

        <?php if ($latestIncident === null): ?>
            <p class="table-empty">No incidents in the last 30 days.</p>
        <?php else: ?>
            <div class="recent-incident__body">
                <div class="recent-incident__title-row">
                    <span class="icon icon--<?= $latestIncident->isOngoing() ? 'alert-circle text-down' : 'check-circle text-up' ?>" aria-hidden="true"></span>
                    <h3 class="recent-incident__title"><?= e($latestIncident->title()) ?></h3>
                    <?php if ($latestIncident->isOngoing()): ?>
                        <span class="badge badge--down">Ongoing</span>
                    <?php else: ?>
                        <span class="badge badge--<?= $latestIncident->closeReason === 'recovered' ? 'up' : 'pending' ?>"><?= e($latestIncident->closeLabel()) ?></span>
                    <?php endif; ?>
                </div>
                <p class="recent-incident__when">
                    <?= e(strtoupper($latestIncident->startedAt->setTimezone(new DateTimeZone('UTC'))->format('M j, Y'))) ?>
                    · <?= $time($latestIncident->startedAt) ?> – <?= $latestIncident->resolvedAt !== null ? $time($latestIncident->resolvedAt) : 'now' ?> UTC
                </p>
                <p class="recent-incident__duration"><?= e(formatDuration($latestIncident->durationSeconds())) ?> downtime<?= $latestIncident->isOngoing() ? ' so far' : '' ?></p>

                <ol class="timeline">
                    <li><time><?= $time($latestIncident->startedAt) ?></time> Server stopped responding: <?= e($latestIncident->title()) ?></li>
                    <?php if ($downEmail?->status === 'sent' && $downEmail->sentAt !== null): ?>
                        <li><time><?= $time($downEmail->sentAt) ?></time> Down alert emailed to <?= e($downEmail->recipient) ?></li>
                    <?php endif; ?>
                    <?php if ($latestIncident->resolvedAt !== null): ?>
                        <li>
                            <time><?= $time($latestIncident->resolvedAt) ?></time>
                            <?= match ($latestIncident->closeReason) {
                                'paused' => 'Monitoring paused',
                                'endpoint_changed' => 'Endpoint changed',
                                default => 'Service recovered',
                            } ?><?= $recoveryEmail?->status === 'sent' ? ' · Recovery email delivered' : '' ?>
                        </li>
                    <?php endif; ?>
                </ol>
            </div>
        <?php endif; ?>

        <footer class="card__footer card__footer--split">
            <span class="<?= $summary['ongoingCount'] > 0 ? 'text-down' : 'text-up' ?>">
                <?= $summary['ongoingCount'] > 0 ? 'Incident ongoing' : 'No active incidents' ?>
            </span>
            <?php if ($latestIncident !== null): ?>
                <a class="card__link" href="<?= $base ?>/incidents#incident-<?= $latestIncident->id ?>">
                    View incident details <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            <?php endif; ?>
        </footer>
    </section>

    <section class="card monitoring-settings" aria-labelledby="monitoring-settings-title">
        <header class="card__header">
            <h2 class="card__title" id="monitoring-settings-title">Monitoring settings</h2>
            <a class="card__link card__link--end" href="<?= $base ?>/edit" data-dialog-open="edit-server">
                Edit <span class="icon icon--arrow-right" aria-hidden="true"></span>
            </a>
        </header>

        <dl class="key-values">
            <div><dt>Check interval</dt><dd><?= e($server->intervalLabel()) ?></dd></div>
            <div><dt>Timeout</dt><dd><?= $server->timeoutSeconds ?> seconds</dd></div>
            <div><dt>Expected response</dt><dd><?= $server->isHttp() ? 'HTTP 2xx' : 'TCP connection' ?></dd></div>
        </dl>

        <div class="monitoring-settings__email">
            <div class="toggle-row">
                <span class="toggle-row__label" id="server-alerts-label">
                    <span class="icon icon--mail" aria-hidden="true"></span>
                    Email alerts
                </span>
                <form action="<?= $base ?>/alerts" method="post">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="enabled" value="<?= $server->alertsEnabled ? '0' : '1' ?>">
                    <button class="switch switch--button" type="submit" role="switch"
                            aria-checked="<?= $server->alertsEnabled ? 'true' : 'false' ?>" aria-labelledby="server-alerts-label"
                            title="<?= $server->alertsEnabled ? 'Turn email alerts off' : 'Turn email alerts on' ?>"></button>
                </form>
            </div>

            <?php if ($server->alertsEnabled): ?>
                <p class="monitoring-settings__recipient"><?= e($alertSettings->recipientEmail) ?></p>
                <p class="toggle-row__text">
                    <?php if ($alertSettings->notifyDown): ?>
                        Notify after <?= e($alertSettings->failureThreshold === 1 ? 'the first failed check' : lcfirst($alertSettings->thresholdLabel())) ?>.
                    <?php else: ?>
                        Down alerts are off in your alert settings.
                    <?php endif; ?>
                    <?= $alertSettings->notifyRecovery ? 'Send a recovery email when the server is back up.' : 'Recovery emails are off.' ?>
                </p>
                <button class="link-button" type="submit" form="server-test-email">
                    <span class="icon icon--send" aria-hidden="true"></span>
                    Send test email
                </button>
            <?php else: ?>
                <p class="toggle-row__text">No emails are sent for this server.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<form id="server-test-email" action="/alert-settings/test" method="post" hidden>
    <?= Csrf::field() ?>
    <input type="hidden" name="return_to" value="<?= $base ?>">
</form>
