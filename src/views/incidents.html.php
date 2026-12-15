<?php
/**
 * Incidents page.
 * Variables: $ongoing (list<Incident>), $closed (list<Incident>), $closedLimitReached (bool),
 *            $emails (incident id => ['down' => Notification, 'recovery' => Notification]),
 *            $alertSettings (AlertSettings), $servers (list<Server>), $coveredCount (int),
 *            $filters (range, server, q), $ranges (days => range name, see IncidentsController::RANGES).
 *
 * All filters belong to one GET form (#incident-filters), so they combine and can be bookmarked.
 */
$rangeIn = t('ranges.' . $ranges[$filters['range']] . '.in');
$isFiltered = $filters['server'] !== null || $filters['q'] !== '';
$utcZone = new DateTimeZone('UTC');
?>
<form id="incident-filters" action="/incidents" method="get" data-autosubmit></form>

<header class="page-header">
    <div>
        <h1 class="page-header__title"><?= e(t('nav.incidents')) ?></h1>
        <p class="page-header__subtitle"><?= e(t('incidents.page.subtitle')) ?></p>
    </div>
    <div class="page-header__actions">
        <label class="visually-hidden" for="incident-range"><?= e(t('servers.overview.time_range')) ?></label>
        <div class="form__select-wrap select-compact">
            <select class="form__input" id="incident-range" name="range" form="incident-filters">
                <?php foreach ($ranges as $days => $name): ?>
                    <option value="<?= $days ?>" <?= $filters['range'] === $days ? 'selected' : '' ?>><?= e(t('ranges.' . $name . '.label')) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="icon icon--chevron-down" aria-hidden="true"></span>
        </div>
    </div>
</header>

<section class="incident-section" aria-labelledby="ongoing-title">
    <h2 class="section-title" id="ongoing-title">
        <?= e(t(count($ongoing) === 1 ? 'incidents.page.ongoing_one' : 'incidents.page.ongoing_many')) ?>
        <span class="section-title__count section-title__count--danger"><?= sprintf('%02d', count($ongoing)) ?></span>
        <span class="section-title__note"><?= e(tn('incidents.page.across_servers', count($servers))) ?></span>
    </h2>

    <?php if ($ongoing === []): ?>
        <div class="all-clear">
            <span class="icon icon--check-circle" aria-hidden="true"></span>
            <div>
                <p class="all-clear__title"><?= e(t('incidents.page.no_ongoing')) ?></p>
                <p class="all-clear__text"><?= e(t('incidents.page.all_responding')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($ongoing as $incident): ?>
        <?php $startedToday = $incident->startedAt->setTimezone($utcZone)->format('Y-m-d') === gmdate('Y-m-d'); ?>
        <article class="incident-card" id="incident-<?= $incident->id ?>" aria-labelledby="incident-title-<?= $incident->id ?>">
            <header class="incident-card__header">
                <span class="icon icon--alert-circle incident-card__icon" aria-hidden="true"></span>
                <div class="incident-card__heading">
                    <h3 class="incident-card__server" id="incident-title-<?= $incident->id ?>">
                        <?= e($incident->serverName) ?>
                        <span class="ongoing-label"><?= e(t('incidents.ongoing')) ?></span>
                    </h3>
                    <p class="incident-card__endpoint"><?= e($incident->shortEndpoint()) ?></p>
                </div>
                <a class="incident-card__link" href="/servers/<?= $incident->serverId ?>">
                    <?= e(t('incidents.page.view_server')) ?>
                    <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            </header>
            <dl class="incident-card__details incident-card__details--with-email">
                <div>
                    <dt><?= e(t('incidents.issue')) ?></dt>
                    <dd class="incident-card__issue"><?= e($incident->title()) ?></dd>
                </div>
                <div>
                    <dt><?= e(t($startedToday ? 'incidents.started_today' : 'incidents.started')) ?></dt>
                    <dd class="incident-card__mono"><?= e(formatUtcTime($incident->startedAt)) ?></dd>
                </div>
                <div>
                    <dt><?= e(t('incidents.duration')) ?></dt>
                    <dd class="incident-card__mono text-down"><?= e(formatDuration($incident->durationSeconds())) ?> · <?= e(t('servers.incidents.ongoing_lower')) ?></dd>
                </div>
                <div class="incident-card__email">
                    <dt class="visually-hidden"><?= e(t('incidents.email_alert')) ?></dt>
                    <dd>
                        <?= View::render('incidents/_email', [
                            'down' => $emails[$incident->id]['down'] ?? null,
                            'recovery' => null,
                        ]) ?>
                    </dd>
                </div>
            </dl>
        </article>
    <?php endforeach; ?>
</section>

<section class="card" aria-labelledby="closed-title">
    <header class="card__header card__header--toolbar">
        <h2 class="card__title" id="closed-title"><?= e(t('incidents.page.resolved')) ?></h2>
        <span class="card__count"><?= sprintf('%02d', count($closed)) ?></span>

        <div class="toolbar">
            <label class="visually-hidden" for="incident-search"><?= e(t('incidents.page.search')) ?></label>
            <input class="form__input toolbar__search" type="search" id="incident-search" name="q" form="incident-filters"
                   value="<?= e($filters['q']) ?>" placeholder="<?= e(t('incidents.page.search')) ?>…" maxlength="100">

            <label class="visually-hidden" for="incident-server"><?= e(t('incidents.server')) ?></label>
            <div class="form__select-wrap select-compact">
                <select class="form__input" id="incident-server" name="server" form="incident-filters">
                    <option value=""><?= e(t('servers.page.all_servers')) ?></option>
                    <?php foreach ($servers as $server): ?>
                        <option value="<?= $server->id ?>" <?= $filters['server'] === $server->id ? 'selected' : '' ?>><?= e($server->name) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="icon icon--chevron-down" aria-hidden="true"></span>
            </div>

            <button class="button button--secondary" type="submit" form="incident-filters" data-autosubmit-button><?= e(t('incidents.page.filter')) ?></button>
        </div>
    </header>

    <?php if ($closed === []): ?>
        <p class="table-empty">
            <?= e(t($isFiltered ? 'incidents.page.no_match' : 'incidents.page.no_resolved', ['range' => $rangeIn])) ?>
        </p>
    <?php else: ?>
        <table class="incident-table">
            <thead>
                <tr>
                    <th scope="col"><?= e(t('incidents.server')) ?></th>
                    <th scope="col"><?= e(t('incidents.issue')) ?></th>
                    <th scope="col"><?= e(t('incidents.started')) ?></th>
                    <th scope="col"><?= e(t('incidents.duration')) ?></th>
                    <th scope="col"><?= e(t('incidents.status')) ?></th>
                    <th scope="col" class="hide-on-tablet"><?= e(t('servers.overview.email_alerts')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($closed as $incident): ?>
                    <?php $startedAt = $incident->startedAt->setTimezone($utcZone); ?>
                    <tr id="incident-<?= $incident->id ?>">
                        <td class="incident-table__server">
                            <a class="server-link server-link--accent" href="/servers/<?= $incident->serverId ?>"><?= e($incident->serverName) ?></a>
                            <span class="server-table__endpoint"><?= e($incident->shortEndpoint()) ?></span>
                        </td>
                        <td class="incident-table__issue" data-label="<?= e(t('incidents.issue')) ?>">
                            <span class="incident-table__mono"><?= e(checkError($incident->cause)) ?></span>
                            <?php if ($incident->statusCode !== null && httpStatusText($incident->statusCode) !== null): ?>
                                <span class="incident-table__sub"><?= e(httpStatusText($incident->statusCode)) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="incident-table__started" data-label="<?= e(t('incidents.started')) ?>">
                            <span><?= e(formatDate($startedAt)) ?></span>
                            <span class="incident-table__sub incident-table__mono"><?= e($startedAt->format('H:i:s')) ?> UTC</span>
                        </td>
                        <td class="incident-table__duration incident-table__mono" data-label="<?= e(t('incidents.duration')) ?>">
                            <?= e(formatDuration($incident->durationSeconds())) ?>
                        </td>
                        <td class="incident-table__status">
                            <span class="badge badge--<?= $incident->closeReason === 'recovered' ? 'up' : 'pending' ?>"><?= e($incident->closeLabel()) ?></span>
                        </td>
                        <td class="incident-table__email hide-on-tablet">
                            <?= View::render('incidents/_email', [
                                'down' => $emails[$incident->id]['down'] ?? null,
                                'recovery' => $emails[$incident->id]['recovery'] ?? null,
                                'compact' => true,
                            ]) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <footer class="card__footer card__footer--split">
        <span>
            <?= e($closedLimitReached
                ? t('incidents.page.showing_most_recent', ['count' => count($closed), 'range' => $rangeIn])
                : tn('incidents.page.showing_resolved', count($closed), ['range' => $rangeIn])) ?>
        </span>
        <span><?= e(t('incidents.newest_first')) ?></span>
    </footer>
</section>

<div class="alerts-summary">
    <span class="alerts-summary__text">
        <span class="icon icon--mail" aria-hidden="true"></span>
        <?= e(t('incidents.page.alerts_to', ['email' => $alertSettings->recipientEmail, 'kinds' => $alertSettings->kindsLabel()])) ?>
        · <?= e(tn('alerts.covered', count($servers), ['covered' => $coveredCount])) ?>
    </span>
    <a href="/alert-settings">
        <?= e(t('nav.alert_settings')) ?>
        <span class="icon icon--arrow-right" aria-hidden="true"></span>
    </a>
</div>
