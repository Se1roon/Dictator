<?php
/**
 * Overview. Variables: $servers (list<Server>), $ongoingIncidents (list<Incident>), $incidentEmails
 * (incident id => ['down' => Notification]), $alertSettings (AlertSettings), $addForm (ServerForm),
 * $addDialogOpen (bool), $user (User).
 */
?>
<header class="page-header">
    <div>
        <h1 class="page-header__title">Infrastructure overview</h1>
        <p class="page-header__subtitle">Your systems at a glance. Nothing left to guesswork.</p>
    </div>
    <?php if ($servers !== []): ?>
        <div class="page-header__actions">
            <a class="button" href="/servers/new" data-dialog-open="add-server">
                <span class="icon icon--plus" aria-hidden="true"></span>
                Add server
            </a>
        </div>
    <?php endif; ?>
</header>

<?php foreach ($ongoingIncidents as $incident): ?>
    <?= View::render('incidents/_banner', [
        'incident' => $incident,
        'downEmail' => $incidentEmails[$incident->id]['down'] ?? null,
    ]) ?>
<?php endforeach; ?>

<?php if ($servers === []): ?>
    <section class="card empty-state">
        <h2 class="empty-state__title">No servers yet</h2>
        <p class="empty-state__text">Add your first server to start monitoring its status, uptime and response time.</p>
        <a class="button" href="/servers/new" data-dialog-open="add-server">
            <span class="icon icon--plus" aria-hidden="true"></span>
            Add server
        </a>
    </section>
<?php else: ?>
    <section class="card" aria-labelledby="servers-title">
        <header class="card__header">
            <h2 class="card__title" id="servers-title">Servers</h2>
            <span class="card__count"><?= sprintf('%02d', count($servers)) ?></span>
        </header>

        <table class="server-table">
            <thead>
                <tr>
                    <th scope="col">Server</th>
                    <th scope="col">Status</th>
                    <th scope="col">Uptime / 30 days</th>
                    <th scope="col">Response</th>
                    <th scope="col">Alerts</th>
                    <th scope="col"><span class="visually-hidden">Details</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($servers as $server): ?>
                    <tr>
                        <td class="server-table__server">
                            <span class="server-table__name">
                                <a class="server-link" href="/servers/<?= $server->id ?>"><?= e($server->name) ?></a>
                                <span class="tag"><?= e($server->protocolLabel()) ?></span>
                            </span>
                            <span class="server-table__endpoint"><?= e($server->shortEndpoint()) ?></span>
                        </td>
                        <td class="server-table__status"><?= View::render('servers/_status', ['server' => $server]) ?></td>
                        <td class="server-table__uptime" data-label="Uptime / 30 days">
                            <span class="server-table__no-data">No data yet</span>
                        </td>
                        <td class="server-table__response" data-label="Response">
                            <?php if ($server->lastCheckedAt === null): ?>
                                <span class="server-table__no-data">—</span>
                            <?php elseif ($server->lastCheckFailed()): ?>
                                <span class="response response--failed"><?= e($server->lastError) ?></span>
                            <?php else: ?>
                                <span class="response"><?= $server->lastResponseMs ?> ms</span>
                            <?php endif; ?>
                        </td>
                        <td class="server-table__alerts" data-label="Alerts">
                            <span class="alerts-state<?= $server->alertsEnabled ? ' alerts-state--on' : '' ?>">
                                <span class="icon icon--mail" aria-hidden="true"></span><?= $server->alertsEnabled ? 'On' : 'Off' ?>
                            </span>
                        </td>
                        <td class="server-table__go">
                            <a class="row-link" href="/servers/<?= $server->id ?>" aria-label="View <?= e($server->name) ?>">
                                <span class="icon icon--chevron-right" aria-hidden="true"></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <footer class="card__footer">
            Showing all <?= count($servers) ?> <?= count($servers) === 1 ? 'server' : 'servers' ?>
        </footer>
    </section>
<?php endif; ?>

<?= View::render('servers/_dialog', [
    'dialogId' => 'add-server',
    'title' => 'Add server',
    'subtitle' => 'Start monitoring an endpoint in a few simple steps.',
    'action' => '/servers',
    'submitLabel' => 'Add server',
    'form' => $addForm,
    'open' => $addDialogOpen,
    'closeUrl' => '/',
    'alertSettings' => $alertSettings,
]) ?>
