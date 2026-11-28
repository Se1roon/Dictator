<?php
/**
 * Server page: heading, tabs, and the current tab's content.
 *
 * Variables: $server (Server), $tab ('overview' | 'incidents' | 'checks'), $tabData (variables for the tab),
 *            $ongoingIncident (?Incident), $ongoingIncidentEmail (?Notification), $alertSettings (AlertSettings),
 *            $editForm (ServerForm), $editDialogOpen (bool), $user (User).
 */
$base = '/servers/' . $server->id;

$tabs = [
    'overview' => ['label' => 'Overview', 'href' => $base],
    'incidents' => ['label' => 'Incidents', 'href' => $base . '/incidents'],
    'checks' => ['label' => 'Check history', 'href' => $base . '/checks'],
];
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
            Last check <?= e(timeAgo($server->lastCheckedAt)) ?> · <?= e(checkOutcome($server->lastError, $server->lastStatusCode)) ?>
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

<nav class="tabs" aria-label="<?= e($server->name) ?> sections">
    <?php foreach ($tabs as $key => $item): ?>
        <a class="tabs__link" href="<?= e($item['href']) ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
    <?php endforeach; ?>
</nav>

<?= View::render('servers/_' . $tab, $tabData + ['server' => $server, 'alertSettings' => $alertSettings]) ?>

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
