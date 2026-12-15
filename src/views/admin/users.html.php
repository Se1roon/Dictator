<?php
/**
 * Administrators only: every account and the servers it monitors.
 * Variables: $accounts (list<UserOverview>), $serversByUser (user id => list<Server>),
 *            $totals (accounts, admins, servers, down), $lastCleanup (?CleanupReport, the latest run
 *            of the daily cleanup job), $user (the signed-in admin).
 */
?>
<header class="page-header">
    <div>
        <h1 class="page-header__title"><?= e(t('admin.users.title')) ?></h1>
        <p class="page-header__subtitle"><?= e(t('admin.users.subtitle')) ?></p>
    </div>
</header>

<div class="stats stats--three">
    <section class="stat">
        <h2 class="stat__label"><?= e(t('admin.users.stat_accounts')) ?></h2>
        <p class="stat__value"><?= $totals['accounts'] ?></p>
        <p class="stat__hint"><?= e(tn('admin.users.administrators', $totals['admins'])) ?></p>
    </section>
    <section class="stat">
        <h2 class="stat__label"><?= e(t('admin.users.stat_servers')) ?></h2>
        <p class="stat__value"><?= $totals['servers'] ?></p>
        <p class="stat__hint"><?= e(t('admin.users.across_accounts')) ?></p>
    </section>
    <section class="stat">
        <h2 class="stat__label"><?= e(t('admin.users.stat_down')) ?></h2>
        <p class="stat__value <?= $totals['down'] > 0 ? 'text-down' : '' ?>"><?= $totals['down'] ?></p>
        <p class="stat__hint"><?= e($totals['down'] > 0 ? t('admin.users.not_counting_paused') : t('admin.users.all_clear')) ?></p>
    </section>
</div>

<section class="card" aria-labelledby="accounts-title">
    <header class="card__header">
        <h2 class="card__title" id="accounts-title"><?= e(t('admin.users.all_accounts')) ?></h2>
        <span class="card__count"><?= sprintf('%02d', $totals['accounts']) ?></span>
    </header>

    <table class="user-table">
        <thead>
            <tr>
                <th scope="col"><?= e(t('admin.users.col_account')) ?></th>
                <th scope="col"><?= e(t('admin.users.col_role')) ?></th>
                <th scope="col"><?= e(t('admin.users.col_servers')) ?></th>
                <th scope="col"><?= e(t('admin.users.col_joined')) ?></th>
                <th scope="col"><?= e(t('admin.users.col_last_sign_in')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($accounts as $account): ?>
                <?php $servers = $serversByUser[$account->id] ?? []; ?>
                <tr id="user-<?= $account->id ?>">
                    <td class="user-table__account">
                        <div class="user-table__person">
                            <?= View::render('_avatar', ['name' => $account->name, 'url' => $account->avatarUrl(), 'class' => 'user-table__avatar']) ?>
                            <span class="user-table__who">
                                <span class="user-table__name">
                                    <?= e($account->name) ?>
                                    <?php if ($account->id === $user->id): ?>
                                        <span class="user-table__you"><?= e(t('admin.users.you')) ?></span>
                                    <?php endif; ?>
                                </span>
                                <span class="user-table__email"><?= e($account->email) ?></span>
                            </span>
                        </div>
                    </td>
                    <td class="user-table__role">
                        <span class="role-badge role-badge--<?= e($account->role->value) ?>"><?= e($account->role->label()) ?></span>
                    </td>
                    <td class="user-table__servers" data-label="<?= e(t('admin.users.col_servers')) ?>">
                        <?php if ($servers === []): ?>
                            <span class="user-table__none"><?= e(t('admin.users.no_servers')) ?></span>
                        <?php else: ?>
                            <p class="user-table__summary">
                                <?= e(implode(' · ', array_filter([
                                    tn('servers.count', $account->serverCount),
                                    $account->downCount > 0 ? tn('servers.count_down', $account->downCount) : null,
                                    $account->pausedCount > 0 ? tn('servers.count_paused', $account->pausedCount) : null,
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
                    <td class="user-table__date user-table__joined" data-label="<?= e(t('admin.users.col_joined')) ?>">
                        <?= e(formatDate($account->joinedAt)) ?>
                    </td>
                    <td class="user-table__date user-table__last" data-label="<?= e(t('admin.users.col_last_sign_in')) ?>">
                        <?= $account->lastLoginAt !== null ? e(timeAgo($account->lastLoginAt)) : '<span class="user-table__none">' . e(t('admin.users.never')) . '</span>' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <footer class="card__footer card__footer--split">
        <span><?= e(t('admin.users.oldest_first')) ?></span>
        <span><?= e(t('admin.users.read_only')) ?></span>
    </footer>
</section>

<p class="cleanup-status<?= $lastCleanup !== null && !$lastCleanup->isOk() ? ' text-down' : '' ?>">
    <span class="icon icon--check-circle" aria-hidden="true"></span>
    <?= e(match (true) {
        $lastCleanup === null => t('admin.cleanup.never'),
        !$lastCleanup->isOk() => t('admin.cleanup.failed', ['ago' => timeAgo($lastCleanup->finishedAt)]),
        default => tn('admin.cleanup.last', $lastCleanup->total(), ['ago' => timeAgo($lastCleanup->finishedAt)]),
    }) ?>
</p>
