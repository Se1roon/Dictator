<?php
/**
 * Administrators only: every account and the servers it monitors.
 * Variables: $accounts (list<UserOverview>), $serversByUser (user id => list<Server>),
 *            $totals (accounts, admins, servers, down), $user (the signed-in admin).
 */
?>
<header class="page-header">
    <div>
        <h1 class="page-header__title">Users</h1>
        <p class="page-header__subtitle">Every account and the servers it monitors. Visible to administrators only.</p>
    </div>
</header>

<div class="stats stats--three">
    <section class="stat">
        <h2 class="stat__label">Accounts</h2>
        <p class="stat__value"><?= $totals['accounts'] ?></p>
        <p class="stat__hint"><?= $totals['admins'] ?> <?= $totals['admins'] === 1 ? 'administrator' : 'administrators' ?></p>
    </section>
    <section class="stat">
        <h2 class="stat__label">Monitored servers</h2>
        <p class="stat__value"><?= $totals['servers'] ?></p>
        <p class="stat__hint">Across all accounts</p>
    </section>
    <section class="stat">
        <h2 class="stat__label">Down right now</h2>
        <p class="stat__value <?= $totals['down'] > 0 ? 'text-down' : '' ?>"><?= $totals['down'] ?></p>
        <p class="stat__hint"><?= $totals['down'] > 0 ? 'Not counting paused servers' : 'All clear' ?></p>
    </section>
</div>

<section class="card" aria-labelledby="accounts-title">
    <header class="card__header">
        <h2 class="card__title" id="accounts-title">All accounts</h2>
        <span class="card__count"><?= sprintf('%02d', $totals['accounts']) ?></span>
    </header>

    <table class="user-table">
        <thead>
            <tr>
                <th scope="col">Account</th>
                <th scope="col">Role</th>
                <th scope="col">Servers</th>
                <th scope="col">Joined</th>
                <th scope="col">Last sign-in</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($accounts as $account): ?>
                <?php $servers = $serversByUser[$account->id] ?? []; ?>
                <tr id="user-<?= $account->id ?>">
                    <td class="user-table__account">
                        <div class="user-table__person">
                            <span class="user-table__avatar" aria-hidden="true"><?= e(initials($account->name)) ?></span>
                            <span class="user-table__who">
                                <span class="user-table__name">
                                    <?= e($account->name) ?>
                                    <?php if ($account->id === $user->id): ?>
                                        <span class="user-table__you">(you)</span>
                                    <?php endif; ?>
                                </span>
                                <span class="user-table__email"><?= e($account->email) ?></span>
                            </span>
                        </div>
                    </td>
                    <td class="user-table__role">
                        <span class="role-badge role-badge--<?= e($account->role->value) ?>"><?= e($account->role->label()) ?></span>
                    </td>
                    <td class="user-table__servers" data-label="Servers">
                        <?php if ($servers === []): ?>
                            <span class="user-table__none">No servers yet</span>
                        <?php else: ?>
                            <p class="user-table__summary">
                                <?= e(implode(' · ', array_filter([
                                    $account->serverCount . ' ' . ($account->serverCount === 1 ? 'server' : 'servers'),
                                    $account->downCount > 0 ? $account->downCount . ' down' : null,
                                    $account->pausedCount > 0 ? $account->pausedCount . ' paused' : null,
                                ]))) ?>
                            </p>
                            <ul class="user-servers">
                                <?php foreach ($servers as $server): ?>
                                    <li class="user-servers__item">
                                        <?= View::render('servers/_status', ['server' => $server]) ?>
                                        <span class="user-servers__text">
                                            <span class="user-servers__name"><?= e($server->name) ?></span>
                                            <span class="user-servers__endpoint"><?= e($server->protocolLabel()) ?> · <?= e($server->shortEndpoint()) ?></span>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </td>
                    <td class="user-table__date" data-label="Joined">
                        <?= e($account->joinedAt->format('M j, Y')) ?>
                    </td>
                    <td class="user-table__date" data-label="Last sign-in">
                        <?= $account->lastLoginAt !== null ? e(timeAgo($account->lastLoginAt)) : '<span class="user-table__none">Never</span>' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <footer class="card__footer card__footer--split">
        <span>Oldest account first</span>
        <span>Read-only · servers can only be changed by their owners</span>
    </footer>
</section>
