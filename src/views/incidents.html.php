<?php
/**
 * Incidents page.
 * Variables: $ongoing (list<Incident>), $closed (list<Incident>), $closedLimitReached (bool),
 *            $emails (incident id => ['down' => Notification, 'recovery' => Notification]),
 *            $alertSettings (AlertSettings), $servers (list<Server>), $coveredCount (int),
 *            $filters (range, server, q), $ranges (days => label).
 *
 * All filters belong to one GET form (#incident-filters), so they combine and can be bookmarked.
 */
$rangeLabel = strtolower($ranges[$filters['range']]);
$isFiltered = $filters['server'] !== null || $filters['q'] !== '';
?>
<form id="incident-filters" action="/incidents" method="get" data-autosubmit></form>

<header class="page-header">
    <div>
        <h1 class="page-header__title">Incidents</h1>
        <p class="page-header__subtitle">Track ongoing outages and review what happened.</p>
    </div>
    <div class="page-header__actions">
        <label class="visually-hidden" for="incident-range">Time range</label>
        <div class="form__select-wrap select-compact">
            <select class="form__input" id="incident-range" name="range" form="incident-filters">
                <?php foreach ($ranges as $days => $label): ?>
                    <option value="<?= $days ?>" <?= $filters['range'] === $days ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="icon icon--chevron-down" aria-hidden="true"></span>
        </div>
    </div>
</header>

<section class="incident-section" aria-labelledby="ongoing-title">
    <h2 class="section-title" id="ongoing-title">
        Ongoing <?= count($ongoing) === 1 ? 'incident' : 'incidents' ?>
        <span class="section-title__count section-title__count--danger"><?= sprintf('%02d', count($ongoing)) ?></span>
        <span class="section-title__note">Across <?= count($servers) ?> monitored <?= count($servers) === 1 ? 'server' : 'servers' ?></span>
    </h2>

    <?php if ($ongoing === []): ?>
        <div class="all-clear">
            <span class="icon icon--check-circle" aria-hidden="true"></span>
            <div>
                <p class="all-clear__title">No ongoing incidents</p>
                <p class="all-clear__text">All monitored servers are responding.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($ongoing as $incident): ?>
        <article class="incident-card" id="incident-<?= $incident->id ?>" aria-labelledby="incident-title-<?= $incident->id ?>">
            <header class="incident-card__header">
                <span class="icon icon--alert-circle incident-card__icon" aria-hidden="true"></span>
                <div class="incident-card__heading">
                    <h3 class="incident-card__server" id="incident-title-<?= $incident->id ?>">
                        <?= e($incident->serverName) ?>
                        <span class="ongoing-label">Ongoing</span>
                    </h3>
                    <p class="incident-card__endpoint"><?= e($incident->shortEndpoint()) ?></p>
                </div>
                <a class="incident-card__link" href="/servers/<?= $incident->serverId ?>">
                    View server
                    <span class="icon icon--arrow-right" aria-hidden="true"></span>
                </a>
            </header>
            <dl class="incident-card__details incident-card__details--with-email">
                <div>
                    <dt>Issue</dt>
                    <dd class="incident-card__issue"><?= e($incident->title()) ?></dd>
                </div>
                <div>
                    <dt>Started <?= str_contains(formatUtcTime($incident->startedAt), ',') ? '' : 'today' ?></dt>
                    <dd class="incident-card__mono"><?= e(formatUtcTime($incident->startedAt)) ?></dd>
                </div>
                <div>
                    <dt>Duration</dt>
                    <dd class="incident-card__mono text-down"><?= e(formatDuration($incident->durationSeconds())) ?> · ongoing</dd>
                </div>
                <div class="incident-card__email">
                    <dt class="visually-hidden">Email alert</dt>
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
        <h2 class="card__title" id="closed-title">Resolved incidents</h2>
        <span class="card__count"><?= sprintf('%02d', count($closed)) ?></span>

        <div class="toolbar">
            <label class="visually-hidden" for="incident-search">Search by server or issue</label>
            <input class="form__input toolbar__search" type="search" id="incident-search" name="q" form="incident-filters"
                   value="<?= e($filters['q']) ?>" placeholder="Search by server or issue…" maxlength="100">

            <label class="visually-hidden" for="incident-server">Server</label>
            <div class="form__select-wrap select-compact">
                <select class="form__input" id="incident-server" name="server" form="incident-filters">
                    <option value="">All servers</option>
                    <?php foreach ($servers as $server): ?>
                        <option value="<?= $server->id ?>" <?= $filters['server'] === $server->id ? 'selected' : '' ?>><?= e($server->name) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="icon icon--chevron-down" aria-hidden="true"></span>
            </div>

            <button class="button button--secondary" type="submit" form="incident-filters" data-autosubmit-button>Filter</button>
        </div>
    </header>

    <?php if ($closed === []): ?>
        <p class="table-empty">
            <?= $isFiltered ? 'No incidents match your search in the ' . e($rangeLabel) . '.' : 'No resolved incidents in the ' . e($rangeLabel) . '.' ?>
        </p>
    <?php else: ?>
        <table class="incident-table">
            <thead>
                <tr>
                    <th scope="col">Server</th>
                    <th scope="col">Issue</th>
                    <th scope="col">Started</th>
                    <th scope="col">Duration</th>
                    <th scope="col">Status</th>
                    <th scope="col">Email alerts</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($closed as $incident): ?>
                    <tr id="incident-<?= $incident->id ?>">
                        <td class="incident-table__server">
                            <a class="server-link server-link--accent" href="/servers/<?= $incident->serverId ?>"><?= e($incident->serverName) ?></a>
                            <span class="server-table__endpoint"><?= e($incident->shortEndpoint()) ?></span>
                        </td>
                        <td class="incident-table__issue" data-label="Issue">
                            <span class="incident-table__mono"><?= e($incident->cause) ?></span>
                            <?php if ($incident->statusCode !== null && httpStatusText($incident->statusCode) !== null): ?>
                                <span class="incident-table__sub"><?= e(httpStatusText($incident->statusCode)) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="incident-table__started" data-label="Started">
                            <span><?= e($incident->startedAt->format('M j, Y')) ?></span>
                            <span class="incident-table__sub incident-table__mono"><?= e($incident->startedAt->format('H:i:s')) ?> UTC</span>
                        </td>
                        <td class="incident-table__duration incident-table__mono" data-label="Duration">
                            <?= e(formatDuration($incident->durationSeconds())) ?>
                        </td>
                        <td class="incident-table__status">
                            <span class="badge badge--<?= $incident->closeReason === 'recovered' ? 'up' : 'pending' ?>"><?= e($incident->closeLabel()) ?></span>
                        </td>
                        <td class="incident-table__email">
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
            <?php if ($closedLimitReached): ?>
                Showing the <?= count($closed) ?> most recent incidents in the <?= e($rangeLabel) ?>
            <?php else: ?>
                Showing <?= count($closed) ?> resolved <?= count($closed) === 1 ? 'incident' : 'incidents' ?> in the <?= e($rangeLabel) ?>
            <?php endif; ?>
        </span>
        <span>Newest first</span>
    </footer>
</section>

<div class="alerts-summary">
    <span class="alerts-summary__text">
        <span class="icon icon--mail" aria-hidden="true"></span>
        Email alerts to <?= e($alertSettings->recipientEmail) ?> · <?= e($alertSettings->kindsLabel()) ?>
        · <?= $coveredCount ?> of <?= count($servers) ?> <?= count($servers) === 1 ? 'server' : 'servers' ?> covered
    </span>
    <a href="/alert-settings">
        Alert settings
        <span class="icon icon--arrow-right" aria-hidden="true"></span>
    </a>
</div>
