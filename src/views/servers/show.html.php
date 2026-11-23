<?php
/**
 * One server. Variables: $server (Server), $editForm (ServerForm), $editDialogOpen (bool), $user (User).
 * Response time, uptime and the Incidents / Check history tabs come with monitoring data.
 */
$base = '/servers/' . $server->id;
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
                <?= View::render('servers/_status', ['server' => $server]) ?>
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
    <li>
        <?php if ($server->isPaused()): ?>
            Paused since <?= e($server->pausedAt->format('M j, Y · H:i')) ?> UTC
        <?php else: ?>
            Not checked yet
        <?php endif; ?>
    </li>
</ul>

<section class="card empty-state">
    <h2 class="empty-state__title">No monitoring data yet</h2>
    <p class="empty-state__text">
        Response times, uptime history and incidents for <?= e($server->name) ?> will appear here once checks start running.
    </p>
</section>

<?= View::render('servers/_dialog', [
    'dialogId' => 'edit-server',
    'title' => 'Edit server',
    'subtitle' => 'Update your endpoint and monitoring preferences.',
    'action' => $base,
    'submitLabel' => 'Save changes',
    'form' => $editForm,
    'open' => $editDialogOpen,
    'closeUrl' => $base,
    'alertEmail' => $user->email,
    'deleteAction' => $base . '/delete',
    'serverName' => $server->name,
]) ?>
