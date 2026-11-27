<?php
/**
 * One server. Variables: $server (Server), $latestChecks (list<Check>), $editForm (ServerForm),
 * $editDialogOpen (bool), $user (User).
 * Charts, uptime history and the Incidents / Check history tabs come later.
 */
$base = '/servers/' . $server->id;

/** What a check found, in a few words: "HTTP 200", "Connected", "Connection timeout". */
$outcome = static fn (?string $error, ?int $statusCode): string =>
    $error ?? ($statusCode !== null ? 'HTTP ' . $statusCode : 'Connected');
?>
<a class="back-link" href="/">
    <span class="icon icon--arrow-left" aria-hidden="true"></span>
    All servers
</a>

<header class="page-header server-header">
    <div class="server-header__main">
        <span class="icon-box" aria-hidden="true"><span class="icon icon--server"></span></span>
        <div>
            <div class="server-header__title-row">
                <h1 class="page-header__title"><?= e($server->name) ?></h1>
                <?= View::render('servers/_status', ['server' => $server, 'long' => true]) ?>
            </div>
            <?php if ($server->isHttp()): ?>
                <a class="server-header__endpoint" href="<?= e($server->endpoint) ?>" target="_blank" rel="noopener noreferrer">
                    <?= e($server->endpoint) ?>
                    <span class="icon icon--arrow-up-right" aria-hidden="true"></span>
                </a>
            <?php else: ?>
                <span class="server-header__endpoint"><?= e($server->endpoint) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="page-header__actions">
        <form action="<?= $base ?>/<?= $server->isPaused() ? 'resume' : 'pause' ?>" method="post">
            <?= Csrf::field() ?>
            <button class="button button--secondary" type="submit">
                <span class="icon icon--<?= $server->isPaused() ? 'play' : 'pause' ?>" aria-hidden="true"></span>
                <?= $server->isPaused() ? 'Resume monitor' : 'Pause monitor' ?>
            </button>
        </form>
        <a class="button button--secondary" href="<?= $base ?>/edit" data-dialog-open="edit-server">
            <span class="icon icon--settings" aria-hidden="true"></span>
            Edit server
        </a>
    </div>
</header>

<ul class="server-meta">
    <li class="server-meta__mono"><?= e($server->protocolLabel()) ?><?= $server->isHttp() ? ' / GET' : '' ?></li>
    <li>Checked <?= e(lcfirst($server->intervalLabel())) ?></li>
    <?php if ($server->isPaused()): ?>
        <li>Paused since <?= e($server->pausedAt->format('M j, Y · H:i')) ?> UTC</li>
    <?php endif; ?>
    <?php if ($server->lastCheckedAt === null): ?>
        <li>Not checked yet</li>
    <?php else: ?>
        <li class="<?= $server->lastCheckFailed() ? 'text-down' : 'text-up' ?>">
            Last check <?= e(timeAgo($server->lastCheckedAt)) ?> · <?= e($outcome($server->lastError, $server->lastStatusCode)) ?>
        </li>
    <?php endif; ?>
</ul>

<?php if ($ongoingIncident !== null): ?>
    <?= View::render('incidents/_banner', [
        'incident' => $ongoingIncident,
        'downEmail' => $ongoingIncidentEmail,
        'title' => 'Ongoing incident',
    ]) ?>
<?php endif; ?>

<?php if ($latestChecks === []): ?>
    <section class="card empty-state">
        <h2 class="empty-state__title">No monitoring data yet</h2>
        <p class="empty-state__text">
            <?= $server->isPaused()
                ? 'Monitoring is paused. Resume it to start checking ' . e($server->name) . '.'
                : 'The first check of ' . e($server->name) . ' runs within a few seconds. Refresh to see it.' ?>
        </p>
    </section>
<?php else: ?>
    <section class="card" aria-labelledby="latest-checks-title">
        <header class="card__header">
            <h2 class="card__title" id="latest-checks-title">Latest checks</h2>
        </header>

        <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Time (UTC)</th>
                    <th scope="col">Result</th>
                    <th scope="col"><?= $server->isHttp() ? 'HTTP status' : 'Details' ?></th>
                    <th scope="col" class="data-table__number">Response time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($latestChecks as $check): ?>
                    <tr>
                        <td class="data-table__mono"><?= e($check->checkedAt->format('M j, Y · H:i:s')) ?></td>
                        <td>
                            <span class="badge badge--<?= $check->isUp ? 'up' : 'down' ?>"><?= $check->isUp ? 'Up' : 'Down' ?></span>
                        </td>
                        <td class="data-table__mono"><?= e($outcome($check->error, $check->statusCode)) ?></td>
                        <td class="data-table__mono data-table__number">
                            <?= $check->responseMs !== null ? $check->responseMs . ' ms' : '—' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <footer class="card__footer">
            The <?= count($latestChecks) ?> most recent checks, newest first.
        </footer>
    </section>
<?php endif; ?>

<?= View::render('servers/_dialog', [
    'dialogId' => 'edit-server',
    'title' => 'Edit server',
    'subtitle' => 'Update your endpoint and monitoring preferences.',
    'action' => $base,
    'submitLabel' => 'Save changes',
    'form' => $editForm,
    'open' => $editDialogOpen,
    'closeUrl' => $base,
    'alertSettings' => $alertSettings,
    'deleteAction' => $base . '/delete',
    'serverName' => $server->name,
]) ?>
