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
    'overview' => ['label' => t('servers.tabs.overview'), 'href' => $base],
    'incidents' => ['label' => t('servers.tabs.incidents'), 'href' => $base . '/incidents'],
    'checks' => ['label' => t('servers.tabs.checks'), 'href' => $base . '/checks'],
];
?>
<a class="back-link" href="/">
    <span class="icon icon--arrow-left" aria-hidden="true"></span>
    <?= e(t('servers.page.all_servers')) ?>
</a>

<?php ## ? Kept current by server-status.js, which asks GET /servers/{id}/status (JSON) every 30 seconds ?>
<header class="page-header server-header" data-server-status="<?= $base ?>/status"
        data-status="<?= e($server->displayStatus()) ?>" data-incident="<?= $ongoingIncident?->id ?? '' ?>">
    <div class="server-header__main">
        <span class="icon-box" aria-hidden="true"><span class="icon icon--server"></span></span>
        <div>
            <div class="server-header__title-row">
                <h1 class="page-header__title"><?= e($server->name) ?></h1>
                <span data-server-badge><?= View::render('servers/_status', ['server' => $server, 'long' => true]) ?></span>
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
                <?= e(t($server->isPaused() ? 'servers.page.resume' : 'servers.page.pause')) ?>
            </button>
        </form>
        <a class="button button--secondary" href="<?= $base ?>/edit" data-dialog-open="edit-server">
            <span class="icon icon--settings" aria-hidden="true"></span>
            <?= e(t('servers.page.edit')) ?>
        </a>
    </div>
</header>

<ul class="server-meta">
    <li class="server-meta__mono"><?= e($server->protocolLabel()) ?><?= $server->isHttp() ? ' / GET' : '' ?></li>
    <li><?= e(t('servers.page.checked', ['interval' => mb_strtolower($server->intervalLabel())])) ?></li>
    <?php if ($server->isPaused()): ?>
        <li><?= e(t('servers.page.paused_since', ['time' => formatDate($server->pausedAt->setTimezone(new DateTimeZone('UTC'))) . ' · ' . $server->pausedAt->setTimezone(new DateTimeZone('UTC'))->format('H:i')])) ?> UTC</li>
    <?php endif; ?>
    <li class="<?= $server->lastCheckedAt === null ? '' : ($server->lastCheckFailed() ? 'text-down' : 'text-up') ?>" data-server-last-check>
        <?= e($server->lastCheckSummary()) ?>
    </li>
</ul>

<?php if ($ongoingIncident !== null): ?>
    <?= View::render('incidents/_banner', [
        'incident' => $ongoingIncident,
        'downEmail' => $ongoingIncidentEmail,
        'title' => t('incidents.banner.ongoing'),
    ]) ?>
<?php endif; ?>

<nav class="tabs" aria-label="<?= e(t('servers.tabs.label', ['name' => $server->name])) ?>">
    <?php foreach ($tabs as $key => $item): ?>
        <a class="tabs__link" href="<?= e($item['href']) ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
    <?php endforeach; ?>
</nav>

<?= View::render('servers/_' . $tab, $tabData + ['server' => $server, 'alertSettings' => $alertSettings]) ?>

<?= View::render('servers/_dialog', [
    'dialogId' => 'edit-server',
    'title' => t('servers.dialog.edit_title'),
    'subtitle' => t('servers.dialog.edit_subtitle'),
    'action' => $base,
    'submitLabel' => t('servers.dialog.save'),
    'form' => $editForm,
    'open' => $editDialogOpen,
    'closeUrl' => $base,
    'alertSettings' => $alertSettings,
    'deleteAction' => $base . '/delete',
    'serverName' => $server->name,
]) ?>
