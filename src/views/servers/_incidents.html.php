<?php
/**
 * Server page, Incidents tab.
 * Variables: $server, $incidents (list<Incident>, newest first), $emails (incident id => kind => Notification),
 *            $range (days), $ranges (days => label).
 */
$base = '/servers/' . $server->id;
$rangeLabel = strtolower($ranges[$range]);
$ongoing = array_values(array_filter($incidents, static fn (Incident $incident): bool => $incident->isOngoing()));
$closed = array_values(array_filter($incidents, static fn (Incident $incident): bool => !$incident->isOngoing()));
$totalDowntime = array_sum(array_map(static fn (Incident $incident): int => $incident->durationSeconds(), $closed));
$utc = static fn (DateTimeImmutable $t, string $format): string => $t->setTimezone(new DateTimeZone('UTC'))->format($format);
?>
<?php if ($ongoing === []): ?>
    <div class="all-clear">
        <span class="icon icon--check-circle" aria-hidden="true"></span>
        <div>
            <p class="all-clear__title">No active incidents</p>
            <p class="all-clear__text">
                <?= $server->isPaused()
                    ? 'Monitoring is paused.'
                    : e($server->name) . ' is ' . ($server->status === 'up' ? 'operational' : 'being monitored') . '. All incidents have been resolved.' ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<form id="server-incident-filters" action="<?= $base ?>/incidents" method="get" data-autosubmit></form>

<div class="section-header">
    <div>
        <h2 class="section-title">Incident history</h2>
        <p class="section-header__note">
            <?= count($closed) ?> resolved <?= count($closed) === 1 ? 'incident' : 'incidents' ?>
            · <?= e($totalDowntime > 0 ? formatDuration($totalDowntime) : '0s') ?> total downtime
        </p>
    </div>
    <div class="section-header__actions">
        <label class="visually-hidden" for="server-incident-range">Time range</label>
        <div class="form__select-wrap select-compact">
            <select class="form__input" id="server-incident-range" name="range" form="server-incident-filters">
                <?php foreach ($ranges as $days => $label): ?>
                    <option value="<?= $days ?>" <?= $range === $days ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="icon icon--chevron-down" aria-hidden="true"></span>
        </div>
        <button class="button button--secondary" type="submit" form="server-incident-filters" data-autosubmit-button>Apply</button>
    </div>
</div>

<?php if ($incidents === []): ?>
    <section class="card">
        <p class="table-empty table-empty--flush">No incidents in the <?= e($rangeLabel) ?>.</p>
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
                <span class="badge badge--down">Ongoing</span>
            <?php else: ?>
                <span class="badge badge--<?= $incident->closeReason === 'recovered' ? 'up' : 'pending' ?>"><?= e($incident->closeLabel()) ?></span>
            <?php endif; ?>
        </header>

        <dl class="incident-detail__facts">
            <div><dt>Incident date</dt><dd><?= e($utc($incident->startedAt, 'M j, Y')) ?></dd></div>
            <div><dt>Started</dt><dd><?= e($utc($incident->startedAt, 'H:i:s')) ?> UTC</dd></div>
            <div>
                <dt><?= $incident->closeReason === null || $incident->closeReason === 'recovered' ? 'Recovered' : 'Closed' ?></dt>
                <dd><?= $incident->resolvedAt !== null ? e($utc($incident->resolvedAt, 'H:i:s')) . ' UTC' : '—' ?></dd>
            </div>
            <div>
                <dt>Duration</dt>
                <dd class="<?= $incident->isOngoing() ? 'text-down' : '' ?>">
                    <?= e(formatDuration($incident->durationSeconds())) ?><?= $incident->isOngoing() ? ' · ongoing' : '' ?>
                </dd>
            </div>
        </dl>

        <div class="incident-detail__emails">
            <h4 class="incident-detail__subtitle">Email notifications</h4>
            <?php if ($down === null && $recovery === null): ?>
                <p class="incident-detail__none">No emails were sent for this incident.</p>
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
                                <?= $email->sentAt !== null ? e($utc($email->sentAt, 'M j, Y · H:i:s')) . ' UTC' : ($email->lastError !== null ? e($email->lastError) : 'Waiting to be sent') ?>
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
        <span>Showing <?= count($incidents) ?> <?= count($incidents) === 1 ? 'incident' : 'incidents' ?> in the <?= e($rangeLabel) ?></span>
        <span>Newest first</span>
    </p>
<?php endif; ?>
