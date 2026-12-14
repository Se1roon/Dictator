<?php
/**
 * Server page, Incidents tab.
 * Variables: $server, $incidents (list<Incident>, newest first), $emails (incident id => kind => Notification),
 *            $range (days), $ranges (days => range name, see IncidentsController::RANGES).
 */
$base = '/servers/' . $server->id;
$rangeIn = t('ranges.' . $ranges[$range] . '.in');
$ongoing = array_values(array_filter($incidents, static fn (Incident $incident): bool => $incident->isOngoing()));
$closed = array_values(array_filter($incidents, static fn (Incident $incident): bool => !$incident->isOngoing()));
$totalDowntime = array_sum(array_map(static fn (Incident $incident): int => $incident->durationSeconds(), $closed));
$utcZone = new DateTimeZone('UTC');
$time = static fn (DateTimeImmutable $t): string => $t->setTimezone($utcZone)->format('H:i:s');
?>
<?php if ($ongoing === []): ?>
    <div class="all-clear">
        <span class="icon icon--check-circle" aria-hidden="true"></span>
        <div>
            <p class="all-clear__title"><?= e(t('servers.overview.no_active_incidents')) ?></p>
            <p class="all-clear__text">
                <?= e(match (true) {
                    $server->isPaused() => t('servers.incidents.paused'),
                    $server->status === 'up' => t('servers.incidents.operational', ['name' => $server->name]),
                    default => t('servers.incidents.monitored', ['name' => $server->name]),
                }) ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<form id="server-incident-filters" action="<?= $base ?>/incidents" method="get" data-autosubmit></form>

<div class="section-header">
    <div>
        <h2 class="section-title"><?= e(t('servers.incidents.history')) ?></h2>
        <p class="section-header__note">
            <?= e(tn('servers.incidents.resolved_count', count($closed))) ?>
            · <?= e(t('servers.incidents.total_downtime', ['duration' => formatDuration($totalDowntime)])) ?>
        </p>
    </div>
    <div class="section-header__actions">
        <label class="visually-hidden" for="server-incident-range"><?= e(t('servers.overview.time_range')) ?></label>
        <div class="form__select-wrap select-compact">
            <select class="form__input" id="server-incident-range" name="range" form="server-incident-filters">
                <?php foreach ($ranges as $days => $name): ?>
                    <option value="<?= $days ?>" <?= $range === $days ? 'selected' : '' ?>><?= e(t('ranges.' . $name . '.label')) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="icon icon--chevron-down" aria-hidden="true"></span>
        </div>
        <button class="button button--secondary" type="submit" form="server-incident-filters" data-autosubmit-button><?= e(t('servers.incidents.apply')) ?></button>
    </div>
</div>

<?php if ($incidents === []): ?>
    <section class="card">
        <p class="table-empty table-empty--flush"><?= e(t('servers.incidents.none_in_range', ['range' => $rangeIn])) ?></p>
    </section>
<?php endif; ?>

<?php foreach ($incidents as $incident): ?>
    <?php
    $down = $emails[$incident->id]['down'] ?? null;
    $recovery = $emails[$incident->id]['recovery'] ?? null;
    ?>
    <article class="card incident-detail" id="incident-<?= $incident->id ?>" aria-labelledby="incident-detail-<?= $incident->id ?>">
        <header class="incident-detail__header">
            <span class="icon icon--<?= $incident->isOngoing() ? 'alert-circle text-down' : 'check-circle text-up' ?>" aria-hidden="true"></span>
            <h3 class="incident-detail__title" id="incident-detail-<?= $incident->id ?>"><?= e($incident->title()) ?></h3>
            <?php if ($incident->isOngoing()): ?>
                <span class="badge badge--down"><?= e(t('incidents.ongoing')) ?></span>
            <?php else: ?>
                <span class="badge badge--<?= $incident->closeReason === 'recovered' ? 'up' : 'pending' ?>"><?= e($incident->closeLabel()) ?></span>
            <?php endif; ?>
        </header>

        <dl class="incident-detail__facts">
            <div><dt><?= e(t('servers.incidents.date')) ?></dt><dd><?= e(formatDate($incident->startedAt->setTimezone($utcZone))) ?></dd></div>
            <div><dt><?= e(t('incidents.started')) ?></dt><dd><?= e($time($incident->startedAt)) ?> UTC</dd></div>
            <div>
                <dt><?= e(t($incident->closeReason === null || $incident->closeReason === 'recovered' ? 'servers.incidents.recovered' : 'servers.incidents.closed')) ?></dt>
                <dd><?= $incident->resolvedAt !== null ? e($time($incident->resolvedAt)) . ' UTC' : '—' ?></dd>
            </div>
            <div>
                <dt><?= e(t('incidents.duration')) ?></dt>
                <dd class="<?= $incident->isOngoing() ? 'text-down' : '' ?>">
                    <?= e(formatDuration($incident->durationSeconds())) ?><?= $incident->isOngoing() ? ' · ' . e(t('servers.incidents.ongoing_lower')) : '' ?>
                </dd>
            </div>
        </dl>

        <div class="incident-detail__emails">
            <h4 class="incident-detail__subtitle"><?= e(t('servers.incidents.email_notifications')) ?></h4>
            <?php if ($down === null && $recovery === null): ?>
                <p class="incident-detail__none"><?= e(t('servers.incidents.no_emails')) ?></p>
            <?php else: ?>
                <div class="incident-detail__email-grid">
                    <?php foreach ([$down, $recovery] as $email): ?>
                        <?php if ($email === null) continue; ?>
                        <div>
                            <span class="email-state email-state--<?= $email->status === 'sent' ? 'sent' : ($email->status === 'failed' ? 'failed' : 'pending') ?>">
                                <span class="icon icon--mail" aria-hidden="true"></span><?= e($email->label()) ?>
                            </span>
                            <span class="email-state__recipient"><?= e($email->recipient) ?></span>
                            <span class="incident-detail__email-time">
                                <?= e(match (true) {
                                    $email->sentAt !== null => formatDate($email->sentAt->setTimezone($utcZone)) . ' · ' . $time($email->sentAt) . ' UTC',
                                    $email->lastError !== null => $email->lastError,
                                    default => t('servers.incidents.waiting_to_send'),
                                }) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>

<?php if ($incidents !== []): ?>
    <p class="list-footer">
        <span><?= e(tn('servers.incidents.showing', count($incidents), ['range' => $rangeIn])) ?></span>
        <span><?= e(t('incidents.newest_first')) ?></span>
    </p>
<?php endif; ?>
